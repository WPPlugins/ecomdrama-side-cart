import './Button.css';

/**
 * EcomDrama Design System button — 5 variants, 3 sizes.
 *
 * @param {Object} props
 * @param {'primary'|'secondary'|'quiet'|'destructive'|'pro'} [props.variant]
 * @param {'sm'|'md'|'lg'} [props.size]
 * @param {boolean} [props.isBusy]
 * @param {boolean} [props.disabled]
 * @param {string} [props.href]  Renders an <a> instead of a <button> when set.
 */
export default function Button( {
	variant = 'secondary',
	size = 'md',
	isBusy = false,
	disabled = false,
	icon,
	href,
	className = '',
	children,
	...rest
} ) {
	const classes = [
		'ed-btn',
		`ed-btn--${ variant }`,
		`ed-btn--${ size }`,
		isBusy ? 'is-busy' : '',
		className,
	]
		.filter( Boolean )
		.join( ' ' );

	const content = (
		<>
			{ icon && (
				<span className="ed-btn__icon" aria-hidden="true">
					{ icon }
				</span>
			) }
			{ isBusy && <span className="ed-btn__spinner" aria-hidden="true" /> }
			<span className="ed-btn__label">{ children }</span>
		</>
	);

	if ( href && ! disabled ) {
		return (
			<a href={ href } className={ classes } { ...rest }>
				{ content }
			</a>
		);
	}

	return (
		<button type="button" className={ classes } disabled={ disabled || isBusy } { ...rest }>
			{ content }
		</button>
	);
}
