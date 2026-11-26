import { useState } from '@wordpress/element';

let counter = 0;

/**
 * A stable id for a field's control, so its <label> (htmlFor) and help text
 * (aria-describedby) belong to it: screen readers read them, and a click on
 * the label focuses the control. The caller's own id wins.
 *
 * @param {string} [id] Id passed by the caller.
 * @return {string}
 */
export default function useFieldId( id ) {
	const [ generated ] = useState( () => `ed-field-${ ++counter }` );

	return id || generated;
}
