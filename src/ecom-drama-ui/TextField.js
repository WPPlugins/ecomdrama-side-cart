import './Field.css';
import useFieldId from './useFieldId';

/**
 * Label + 40px text input + help/error text — the standard settings-form field.
 *
 * @param {Object} props
 * @param {string} [props.id]
 * @param {string} [props.label]
 * @param {string} [props.help]
 * @param {string} [props.error]
 * @param {string} [props.type]
 * @param {string|number} props.value
 * @param {(value: string) => void} props.onChange
 */
export default function TextField( { id, label, help, error, type = 'text', value, onChange, ...rest } ) {
	const fieldId = useFieldId( id );
	const note = error || help;

	return (
		<div className="ed-field">
			{ label && (
				<label className="ed-field__label" htmlFor={ fieldId }>
					{ label }
				</label>
			) }
			<input
				id={ fieldId }
				type={ type }
				className={ `ed-field__input${ error ? ' has-error' : '' }` }
				value={ value }
				onChange={ ( event ) => onChange( event.target.value ) }
				aria-invalid={ error ? true : undefined }
				aria-describedby={ note ? `${ fieldId }-note` : undefined }
				{ ...rest }
			/>
			{ error && (
				<div className="ed-field__error" id={ `${ fieldId }-note` }>
					{ error }
				</div>
			) }
			{ ! error && help && (
				<div className="ed-field__help" id={ `${ fieldId }-note` }>
					{ help }
				</div>
			) }
		</div>
	);
}
