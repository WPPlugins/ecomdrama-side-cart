import { useRef, useState } from '@wordpress/element';
import { ComboboxControl } from '@wordpress/components';
import { __, sprintf } from '@wordpress/i18n';
import './MultiPicker.css';

/**
 * Generic "search and pick up to `max`" control — a search box (debounced,
 * backed by whatever `searchFn` the caller supplies: WooCommerce's own
 * product search for "Specific products", WordPress' core taxonomy REST
 * search for "Product category"/"Product tag") plus a removable, optionally
 * drag-reorderable list of what's selected. One shared component instead of
 * three near-identical copies (the pattern Progressive Discount and Smart
 * Cross Sell each hand-rolled separately for their own product pickers).
 *
 * @param {Object}                        props
 * @param {Array<{id:number,name:string}>} props.value
 * @param {(value: Array<{id:number,name:string}>) => void} props.onChange
 * @param {(term: string) => Promise<Array<{id:number,text:string}>>} props.searchFn
 * @param {number}  props.max
 * @param {boolean} [props.reorderable] Shows drag handles and allows
 *                                      reordering — meaningful for
 *                                      "Specific products" (display order),
 *                                      not for category/tag lists.
 */
export default function MultiPicker( { value, onChange, searchFn, max, reorderable = false } ) {
	const [ options, setOptions ] = useState( [] );
	const [ inputValue, setInputValue ] = useState( '' );
	const [ dragIndex, setDragIndex ] = useState( null );
	const debounceRef = useRef();

	const handleInputChange = ( term ) => {
		clearTimeout( debounceRef.current );

		if ( ! term ) {
			setOptions( [] );
			return;
		}

		debounceRef.current = setTimeout( () => {
			searchFn( term ).then( ( results ) => {
				const selectedIds = value.map( ( item ) => item.id );
				setOptions(
					results
						.filter( ( r ) => ! selectedIds.includes( r.id ) )
						.map( ( r ) => ( { value: String( r.id ), label: r.text } ) )
				);
			} );
		}, 300 );
	};

	const handleAdd = ( newValue ) => {
		if ( ! newValue || value.length >= max ) {
			return;
		}

		const match = options.find( ( o ) => o.value === newValue );

		onChange( [ ...value, { id: Number( newValue ), name: match ? match.label : newValue } ] );
		setInputValue( '' );
		setOptions( [] );
	};

	const handleRemove = ( id ) => {
		onChange( value.filter( ( item ) => item.id !== id ) );
	};

	const moveItem = ( fromIndex, toIndex ) => {
		const next = value.slice();
		const [ moved ] = next.splice( fromIndex, 1 );
		next.splice( toIndex, 0, moved );
		onChange( next );
	};

	const atMax = value.length >= max;

	return (
		<div className="sc-multi-picker">
			{ value.length > 0 && (
				<ul className="sc-multi-picker__list">
					{ value.map( ( item, index ) => (
						<li
							key={ item.id }
							className={ `sc-multi-picker__item${ dragIndex === index ? ' is-dragging' : '' }` }
							draggable={ reorderable }
							onDragStart={ () => setDragIndex( index ) }
							onDragEnter={ () => {
								if ( reorderable && null !== dragIndex && dragIndex !== index ) {
									moveItem( dragIndex, index );
									setDragIndex( index );
								}
							} }
							onDragOver={ ( event ) => reorderable && event.preventDefault() }
							onDragEnd={ () => setDragIndex( null ) }
						>
							{ reorderable && (
								<span className="sc-multi-picker__handle" aria-hidden="true">
									⠿
								</span>
							) }
							<span className="sc-multi-picker__item-name">{ item.name }</span>
							<button
								type="button"
								className="sc-multi-picker__item-remove"
								onClick={ () => handleRemove( item.id ) }
								aria-label={ sprintf( __( 'Remove %s', 'ecomdrama-side-cart' ), item.name ) }
							>
								×
							</button>
						</li>
					) ) }
				</ul>
			) }

			{ atMax ? (
				<p className="sc-multi-picker__max-note">
					{ sprintf( __( 'Maximum of %d reached.', 'ecomdrama-side-cart' ), max ) }
				</p>
			) : (
				<ComboboxControl
					__next40pxDefaultSize
					className="sc-multi-picker__combobox"
					label={ sprintf( __( 'Add (%1$d/%2$d)', 'ecomdrama-side-cart' ), value.length, max ) }
					value={ inputValue }
					options={ options }
					onFilterValueChange={ handleInputChange }
					onChange={ handleAdd }
				/>
			) }
		</div>
	);
}
