import { createContext, useCallback, useContext, useMemo, useRef, useState } from '@wordpress/element';
import './Toast.css';

const ToastContext = createContext( null );

let nextId = 0;

/**
 * Mount once at the root of a React admin app (see admin-app/app.js) to
 * enable useToast() anywhere below it. Unrelated to WordPress' own
 * admin_notices — this is transient feedback for actions this React app
 * itself takes (a save succeeded, a request failed), not page-load notices.
 *
 * Shared across every EcomDrama plugin (wp-content/ecom-drama-shared/ui-src)
 * — each plugin's own webpack config aliases `@ecom-drama-ui` to this
 * folder, so this file is bundled into each plugin's own compiled output,
 * not loaded across plugins at runtime.
 *
 * @param {Object} props
 * @param {import('@wordpress/element').ReactNode} props.children
 * @param {string} [props.dismissLabel] Accessible label for each toast's ×
 *        button — pass your own plugin's translated string (this file has
 *        no text domain of its own, so it can't call __() itself).
 */
export function ToastProvider( { children, dismissLabel = 'Dismiss' } ) {
	const [ toasts, setToasts ] = useState( [] );
	const timers = useRef( {} );

	const dismiss = useCallback( ( id ) => {
		setToasts( ( current ) => current.filter( ( toast ) => toast.id !== id ) );
		clearTimeout( timers.current[ id ] );
		delete timers.current[ id ];
	}, [] );

	const push = useCallback(
		( variant, message, duration = 4000 ) => {
			const id = ++nextId;
			setToasts( ( current ) => [ ...current, { id, message, variant } ] );
			timers.current[ id ] = setTimeout( () => dismiss( id ), duration );
		},
		[ dismiss ]
	);

	const api = useMemo(
		() => ( {
			success: ( message, duration ) => push( 'success', message, duration ),
			error: ( message, duration ) => push( 'error', message, duration ),
		} ),
		[ push ]
	);

	return (
		<ToastContext.Provider value={ api }>
			{ children }
			<div className="ed-toast-stack" role="status" aria-live="polite">
				{ toasts.map( ( toast ) => (
					<div key={ toast.id } className={ `ed-toast ed-toast--${ toast.variant }` }>
						<span className="ed-toast__message">{ toast.message }</span>
						<button
							type="button"
							className="ed-toast__dismiss"
							aria-label={ dismissLabel }
							onClick={ () => dismiss( toast.id ) }
						>
							×
						</button>
					</div>
				) ) }
			</div>
		</ToastContext.Provider>
	);
}

/**
 * @return {{success: (message: string, duration?: number) => void, error: (message: string, duration?: number) => void}}
 */
export function useToast() {
	const context = useContext( ToastContext );

	if ( ! context ) {
		throw new Error( 'useToast() must be used within a <ToastProvider>.' );
	}

	return context;
}
