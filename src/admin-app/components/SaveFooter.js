import { useState } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import Button from '@ecom-drama-ui/Button';
import { CardFooter } from '@ecom-drama-ui/Card';
import { useToast } from '@ecom-drama-ui/Toast';
import { getSettings, updateSettings } from '../api';
import errorMessage from '@ecom-drama-ui/errorMessage';

/**
 * Saves `keys` (section => setting keys) from the local settings on top of
 * freshly read ones, then takes the saved values of those keys back.
 *
 * @param {Object} props
 * @param {Object} props.settings    Local settings.
 * @param {Function} props.setSettings
 * @param {Object} props.keys        e.g. { general: [ 'auto_open' ] }.
 */
export default function SaveFooter( { settings, setSettings, keys } ) {
	const [ saving, setSaving ] = useState( false );
	const toast = useToast();

	const pick = ( source, target ) => {
		const result = { ...target };

		Object.keys( keys ).forEach( ( section ) => {
			result[ section ] = { ...target[ section ] };

			keys[ section ].forEach( ( key ) => {
				result[ section ][ key ] = source[ section ][ key ];
			} );
		} );

		return result;
	};

	const handleSave = () => {
		setSaving( true );

		getSettings()
			.then( ( fresh ) => updateSettings( pick( settings, fresh ) ) )
			.then( ( saved ) => {
				setSettings( ( current ) => pick( saved, current ) );
				setSaving( false );
				toast.success( __( 'Saved.', 'ecomdrama-side-cart' ) );
			} )
			.catch( ( err ) => {
				setSaving( false );
				toast.error( errorMessage( err, __( 'Could not save settings. Please try again.', 'ecomdrama-side-cart' ) ) );
			} );
	};

	return (
		<CardFooter>
			<Button variant="primary" isBusy={ saving } disabled={ saving } onClick={ handleSave }>
				{ __( 'Save settings', 'ecomdrama-side-cart' ) }
			</Button>
		</CardFooter>
	);
}
