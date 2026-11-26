import './Field.css';
import useFieldId from './useFieldId';

/**
 * Label + textarea + help text — same visual family as TextField.
 *
 * @param {Object} props
 * @param {string} [props.id]
 * @param {string} [props.label]
 * @param {string} [props.help]
 * @param {string} props.value
 * @param {(value: string) => void} props.onChange
 * @param {number} [props.rows]
 */
export default function TextareaField( { id, label, help, value, onChange, rows = 3, ...rest } ) {
	const fieldId = useFieldId( id );

	return (
		<div className="ed-field">
			{ label && (
				<label className="ed-field__label" htmlFor={ fieldId }>
					{ label }
				</label>
			) }
			<textarea
				id={ fieldId }
				className="ed-field__textarea"
				value={ value }
				rows={ rows }
				onChange={ ( event ) => onChange( event.target.value ) }
				aria-describedby={ help ? `${ fieldId }-help` : undefined }
				{ ...rest }
			/>
			{ help && (
				<div className="ed-field__help" id={ `${ fieldId }-help` }>
					{ help }
				</div>
			) }
		</div>
	);
}
