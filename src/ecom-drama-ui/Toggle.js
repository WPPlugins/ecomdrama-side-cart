import './Toggle.css';

/**
 * Accessible switch control (real checkbox input under the hood, styled as a
 * track/knob) — replaces @wordpress/components' ToggleControl.
 *
 * @param {Object} props
 * @param {boolean} props.checked
 * @param {(checked: boolean) => void} props.onChange
 * @param {boolean} [props.disabled]
 * @param {string} [props.label]  Visible label, rendered next to the switch.
 * @param {string} [props.ariaLabel]  Use instead of/in addition to props.label when there's no visible text.
 */
export default function Toggle( { checked, onChange, disabled = false, label, ariaLabel } ) {
	return (
		<label className={ `ed-toggle${ disabled ? ' is-disabled' : '' }` }>
			<input
				type="checkbox"
				className="ed-toggle__input"
				checked={ checked }
				disabled={ disabled }
				aria-label={ ariaLabel || label }
				onChange={ ( event ) => onChange( event.target.checked ) }
			/>
			<span className="ed-toggle__track">
				<span className="ed-toggle__knob" />
			</span>
			{ label && <span className="ed-toggle__label">{ label }</span> }
		</label>
	);
}
