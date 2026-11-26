import { useEffect, useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import Button from '@ecom-drama-ui/Button';
import { Card, CardBody, CardFooter } from '@ecom-drama-ui/Card';
import SettingsRow from '@ecom-drama-ui/SettingsRow';
import SegmentedControl from '@ecom-drama-ui/SegmentedControl';
import SelectField from '@ecom-drama-ui/SelectField';
import TextField from '@ecom-drama-ui/TextField';
import Toggle from '@ecom-drama-ui/Toggle';
import { useToast } from '@ecom-drama-ui/Toast';
import MultiPicker from './MultiPicker';
import { getSettings, updateSettings, searchProducts, searchTerms } from '../api';
import './CrossSellTab.css';
import errorMessage from '@ecom-drama-ui/errorMessage';

const SOURCE_OPTIONS = [
	{ value: 'specific', label: __( 'Specific products', 'ecomdrama-side-cart' ) },
	{ value: 'category', label: __( 'Product category', 'ecomdrama-side-cart' ) },
	{ value: 'tag', label: __( 'Product tag', 'ecomdrama-side-cart' ) },
];

const ORDER_OPTIONS = [
	{ value: 'default', label: __( 'Default', 'ecomdrama-side-cart' ) },
	{ value: 'price_asc', label: __( 'Price: Low to High', 'ecomdrama-side-cart' ) },
	{ value: 'price_desc', label: __( 'Price: High to Low', 'ecomdrama-side-cart' ) },
	{ value: 'random', label: __( 'Random', 'ecomdrama-side-cart' ) },
	{ value: 'manual', label: __( 'Manual', 'ecomdrama-side-cart' ) },
];

const LAYOUT_OPTIONS = [
	{ value: 'list', label: __( 'List', 'ecomdrama-side-cart' ) },
	{ value: 'slider', label: __( 'Slider', 'ecomdrama-side-cart' ) },
	{ value: 'grid', label: __( 'Grid', 'ecomdrama-side-cart' ) },
];

const MAX_PRODUCTS_LIMIT = 4;

export default function CrossSellTab() {
	const [ crossSell, setCrossSell ] = useState( null );
	// A product id means nothing once source is "category", so each source
	// keeps its own picks here — switching the segmented control just swaps
	// which one is shown instead of destroying whichever isn't currently
	// active. Seeded from the loaded/saved settings, then kept in sync as the
	// picker is edited (see handlePickerChange/handleSave).
	const [ sourcePicks, setSourcePicks ] = useState( {} );
	const [ saving, setSaving ] = useState( false );
	const toast = useToast();

	useEffect( () => {
		getSettings().then( ( settings ) => {
			setCrossSell( settings.cross_sell );
			setSourcePicks( { [ settings.cross_sell.source ]: settings.cross_sell.source_items || [] } );
		} );
	}, [] );

	if ( ! crossSell ) {
		return (
			<Card>
				<CardBody>
					<p>{ __( 'Loading…', 'ecomdrama-side-cart' ) }</p>
				</CardBody>
			</Card>
		);
	}

	const update = ( patch ) => setCrossSell( ( current ) => ( { ...current, ...patch } ) );

	const handleSourceChange = ( source ) => {
		const items = sourcePicks[ source ] || [];
		update( { source, source_ids: items.map( ( item ) => item.id ), source_items: items } );
	};

	const handlePickerChange = ( items ) => {
		setSourcePicks( ( current ) => ( { ...current, [ crossSell.source ]: items } ) );
		update( { source_ids: items.map( ( item ) => item.id ), source_items: items } );
	};

	const handleSave = () => {
		setSaving( true );

		getSettings()
			.then( ( fresh ) => updateSettings( { ...fresh, cross_sell: crossSell } ) )
			.then( ( saved ) => {
				setCrossSell( saved.cross_sell );
				setSourcePicks( ( current ) => ( { ...current, [ saved.cross_sell.source ]: saved.cross_sell.source_items || [] } ) );
				setSaving( false );
				toast.success( __( 'Saved.', 'ecomdrama-side-cart' ) );
			} )
			.catch( ( err ) => {
				setSaving( false );
				toast.error( errorMessage( err, __( 'Could not save settings. Please try again.', 'ecomdrama-side-cart' ) ) );
			} );
	};

	const pickerSearchFn = 'specific' === crossSell.source
		? searchProducts
		: ( term ) => searchTerms( 'category' === crossSell.source ? 'product_cat' : 'product_tag', term );

	const pickerLabel = {
		specific: __( 'Products, in the order they appear', 'ecomdrama-side-cart' ),
		category: __( 'Categories to draw from', 'ecomdrama-side-cart' ),
		tag: __( 'Tags to draw from', 'ecomdrama-side-cart' ),
	}[ crossSell.source ];

	return (
		<Card className="sc-editor-card">
			<div className="sc-editor-card__title">{ __( 'Cross-sell section', 'ecomdrama-side-cart' ) }</div>
			<div className="sc-editor-card__subtitle">
				{ __( 'Side Cart\'s own product recommendations. Turn this slot on or off, and reorder it, from the Slots tab.', 'ecomdrama-side-cart' ) }
			</div>

			<SettingsRow
				label={ __( 'Title', 'ecomdrama-side-cart' ) }
				help={ __( 'Leave empty to use the default "You may also like".', 'ecomdrama-side-cart' ) }
				control={
					<TextField
						value={ crossSell.title }
						placeholder={ __( 'You may also like', 'ecomdrama-side-cart' ) }
						onChange={ ( title ) => update( { title } ) }
					/>
				}
			/>

			<SettingsRow
				label={ __( 'Description', 'ecomdrama-side-cart' ) }
				help={ __( 'Optional, shown under the title.', 'ecomdrama-side-cart' ) }
				control={
					<TextField
						value={ crossSell.description }
						onChange={ ( description ) => update( { description } ) }
					/>
				}
			/>

			<SettingsRow
				label={ __( 'Product source', 'ecomdrama-side-cart' ) }
				help={ __( 'The source of the products to display in the cross sell section.', 'ecomdrama-side-cart' ) }
				control={
					<SegmentedControl
						options={ SOURCE_OPTIONS }
						value={ crossSell.source }
						onChange={ handleSourceChange }
					/>
				}
			/>

			{ /* Full-width block instead of SettingsRow's side-by-side layout —
			     the search-and-pick list needs real room, not the narrow
			     right-hand column every other, simpler control here uses. */ }
			<div className="sc-cross-sell-picker-row">
				<label className="sc-cross-sell-picker-row__label">{ pickerLabel }</label>
				<MultiPicker
					value={ crossSell.source_items || [] }
					onChange={ handlePickerChange }
					searchFn={ pickerSearchFn }
					max={ MAX_PRODUCTS_LIMIT }
					reorderable={ 'specific' === crossSell.source }
				/>
			</div>

			<SettingsRow
				label={ __( 'Maximum products', 'ecomdrama-side-cart' ) }
				help={ __( 'Side Cart\'s drawer is a narrow space — 4 is the ceiling.', 'ecomdrama-side-cart' ) }
				control={
					<div className="sc-range-field">
						<input
							type="range"
							min="1"
							max={ MAX_PRODUCTS_LIMIT }
							step="1"
							value={ crossSell.max_products }
							onChange={ ( event ) => update( { max_products: Number( event.target.value ) } ) }
						/>
						<span className="sc-range-field__value">{ crossSell.max_products }</span>
					</div>
				}
			/>

			<SettingsRow
				label={ __( 'Exclude products already in cart', 'ecomdrama-side-cart' ) }
				help={ __( 'Exclude products that are already in the cart from the cross sell section.', 'ecomdrama-side-cart' ) }
				control={
					<Toggle
						checked={ !! crossSell.exclude_in_cart }
						onChange={ ( exclude_in_cart ) => update( { exclude_in_cart } ) }
					/>
				}
			/>

			<SettingsRow
				label={ __( 'Exclude out of stock', 'ecomdrama-side-cart' ) }
				help={ __( 'Exclude products that are out of stock from the cross sell section.', 'ecomdrama-side-cart' ) }
				control={
					<Toggle
						checked={ !! crossSell.exclude_out_of_stock }
						onChange={ ( exclude_out_of_stock ) => update( { exclude_out_of_stock } ) }
					/>
				}
			/>

			<SettingsRow
				label={ __( 'Product order', 'ecomdrama-side-cart' ) }
				help={ 'specific' === crossSell.source ? __( 'Manual reordering uses the picker list above (drag to reorder).', 'ecomdrama-side-cart' ) : __( 'The order of the products in the cross sell section. ⚠ Manual reordering works only for "Specific products" source.', 'ecomdrama-side-cart' ) }
				control={
					<SelectField
						value={ crossSell.order }
						onChange={ ( order ) => update( { order } ) }
					>
						{ ORDER_OPTIONS.map( ( option ) => (
							<option key={ option.value } value={ option.value }>
								{ option.label }
							</option>
						) ) }
					</SelectField>
				}
			/>

			<SettingsRow
				label={ __( 'Display layout', 'ecomdrama-side-cart' ) }
				help={ __( 'How the products are displayed in the cross sell section.', 'ecomdrama-side-cart' ) }
				control={
					<SegmentedControl
						options={ LAYOUT_OPTIONS }
						value={ crossSell.layout }
						onChange={ ( layout ) => update( { layout } ) }
					/>
				}
				isLast
			/>

			<div className="sc-editor-card__title" style={ { marginTop: '28px' } }>
				{ __( 'Product card elements', 'ecomdrama-side-cart' ) }
			</div>
			<div className="sc-editor-card__subtitle">
				{ __( 'Rating and short description are off by default — in a narrow drawer they turn a card into a paragraph.', 'ecomdrama-side-cart' ) }
			</div>

			<SettingsRow
				label={ __( 'Image', 'ecomdrama-side-cart' ) }
				control={ <Toggle checked={ !! crossSell.card_image } onChange={ ( card_image ) => update( { card_image } ) } /> }
			/>
			<SettingsRow
				label={ __( 'Name*', 'ecomdrama-side-cart' ) }
				control={ <Toggle checked disabled /> }
			/>
			<SettingsRow
				label={ __( 'Price*', 'ecomdrama-side-cart' ) }
				control={ <Toggle checked disabled /> }
			/>
			<SettingsRow
				label={ __( 'Sale price', 'ecomdrama-side-cart' ) }
				control={ <Toggle checked={ !! crossSell.card_sale_price } onChange={ ( card_sale_price ) => update( { card_sale_price } ) } /> }
			/>
			<SettingsRow
				label={ __( 'Rating', 'ecomdrama-side-cart' ) }
				control={ <Toggle checked={ !! crossSell.card_rating } onChange={ ( card_rating ) => update( { card_rating } ) } /> }
			/>
			<SettingsRow
				label={ __( 'Short description', 'ecomdrama-side-cart' ) }
				control={ <Toggle checked={ !! crossSell.card_description } onChange={ ( card_description ) => update( { card_description } ) } /> }
			/>
			<SettingsRow
				label={ __( 'Add to cart*', 'ecomdrama-side-cart' ) }
				control={ <Toggle checked disabled /> }
				isLast
			/>

			<CardFooter>
				<Button variant="primary" isBusy={ saving } disabled={ saving } onClick={ handleSave }>
					{ __( 'Save settings', 'ecomdrama-side-cart' ) }
				</Button>
			</CardFooter>
		</Card>
	);
}
