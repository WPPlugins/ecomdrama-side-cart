import './Card.css';

/**
 * Bordered/rounded container, replacing @wordpress/components' Card family.
 * Sub-components mirror that API shape (Card, CardHeader, CardBody, CardFooter)
 * so existing call sites only need an import swap.
 */
export function Card( { className = '', children, ...rest } ) {
	return (
		<div className={ `ed-card ${ className }` } { ...rest }>
			{ children }
		</div>
	);
}

export function CardHeader( { className = '', children, ...rest } ) {
	return (
		<div className={ `ed-card__header ${ className }` } { ...rest }>
			{ children }
		</div>
	);
}

export function CardBody( { className = '', children, ...rest } ) {
	return (
		<div className={ `ed-card__body ${ className }` } { ...rest }>
			{ children }
		</div>
	);
}

export function CardFooter( { className = '', children, ...rest } ) {
	return (
		<div className={ `ed-card__footer ${ className }` } { ...rest }>
			{ children }
		</div>
	);
}

export default Card;
