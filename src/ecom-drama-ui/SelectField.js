import './Field.css';
import useFieldId from './useFieldId';

/**
 * Label + native select + help text. Pass options as <option> children,
 * same as a plain native select.
 *
 * @param {Object} props
 * @param {string} [props.id]
 * @param {string} [props.label]
 * @param {string} [props.help]
 * @param {string} props.value
 * @param {(value: string) => void} props.onChange
 */
export default function SelectField( { id, label, help, value, onChange, children, ...rest } ) {
	const fieldId = useFieldId( id );

	return (
		<div className="ed-field">
			{ label && (
				<label className="ed-field__label" htmlFor={ fieldId }>
					{ label }
				</label>
			) }
			<div className="ed-field__select-wrap">
				<select
					id={ fieldId }
					className="ed-field__select"
					value={ value }
					onChange={ ( event ) => onChange( event.target.value ) }
					aria-describedby={ help ? `${ fieldId }-help` : undefined }
					{ ...rest }
				>
					{ children }
				</select>
				<span className="ed-field__select-arrow" aria-hidden="true">
					▼
				</span>
			</div>
			{ help && (
				<div className="ed-field__help" id={ `${ fieldId }-help` }>
					{ help }
				</div>
			) }
		</div>
	);
}
