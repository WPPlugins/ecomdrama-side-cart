import './StatusPill.css';

/**
 * Replaces StatusBadge — status color is reserved for actual status, never
 * decoration. Only "Active" gets the success treatment; every other state
 * (Draft/Disabled/Archived) is neutral, since none of them is itself a
 * problem the merchant needs to react to.
 *
 * @param {Object} props
 * @param {string} props.status
 * @param {string} props.label
 */
export default function StatusPill( { status, label } ) {
	const isActive = 'pd-active' === status;

	return (
		<span className={ `ed-status-pill ${ isActive ? 'is-success' : 'is-neutral' }` }>
			{ label }
		</span>
	);
}
