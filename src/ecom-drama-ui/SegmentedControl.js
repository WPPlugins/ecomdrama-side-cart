import './SegmentedControl.css';

/**
 * Compact 2-4 option picker (pill track with a sliding active segment).
 *
 * @param {Object} props
 * @param {Array<{value: string, label: string}>} props.options
 * @param {string} props.value
 * @param {(value: string) => void} props.onChange
 */
export default function SegmentedControl( { options, value, onChange } ) {
	return (
		<div className="ed-segmented">
			{ options.map( ( option ) => (
				<button
					key={ option.value }
					type="button"
					className={ `ed-segmented__option${ option.value === value ? ' is-active' : '' }` }
					onClick={ () => option.value !== value && onChange( option.value ) }
				>
					{ option.label }
				</button>
			) ) }
		</div>
	);
}
