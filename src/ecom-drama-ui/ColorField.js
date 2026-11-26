import './Field.css';
import './ColorField.css';
import useFieldId from './useFieldId';

/**
 * Label + native color swatch + hex text input — deliberately a plain
 * `<input type="color">` rather than @wordpress/components' ColorPicker
 * (which needs a Popover host): this is the simplest control that still
 * gives an accurate preview and works everywhere a SettingsRow does.
 *
 * @param {Object} props
 * @param {string} [props.id]
 * @param {string} [props.label]
 * @param {string} [props.help]
 * @param {string} props.value  Hex color, e.g. '#2f62a8'.
 * @param {(value: string) => void} props.onChange
 */
export default function ColorField( { id, label, help, value, onChange } ) {
	const fieldId = useFieldId( id );

	return (
		<div className="ed-field ed-color-field">
			{ label && (
				<label className="ed-field__label" htmlFor={ fieldId }>
					{ label }
				</label>
			) }
			<div className="ed-color-field__row">
				<input
					type="color"
					className="ed-color-field__swatch"
					aria-label={ label }
					value={ value }
					onChange={ ( event ) => onChange( event.target.value ) }
				/>
				<input
					id={ fieldId }
					type="text"
					className="ed-field__input ed-color-field__hex"
					aria-describedby={ help ? `${ fieldId }-help` : undefined }
					value={ value }
					onChange={ ( event ) => onChange( event.target.value ) }
				/>
			</div>
			{ help && (
				<div className="ed-field__help" id={ `${ fieldId }-help` }>
					{ help }
				</div>
			) }
		</div>
	);
}
