import { __ } from '@wordpress/i18n';
import './MasterToggle.css';

/**
 * Plugin-wide on/off switch shown in the app header — a global kill switch
 * for the storefront drawer (see Sidecart_Plugin::is_enabled() on the PHP side).
 *
 * @param {Object}   props
 * @param {boolean}  props.enabled
 * @param {Function} props.onChange
 */
export default function MasterToggle( { enabled, onChange } ) {
	return (
		<div
			className="sc-master-toggle"
			onClick={ () => onChange( ! enabled ) }
			title={ __( 'Turns the cart drawer on or off storefront-wide', 'ecomdrama-side-cart' ) }
		>
			<span className={ `sc-master-toggle__track${ enabled ? ' is-on' : '' }` }>
				<span className="sc-master-toggle__knob" />
			</span>
			<span className="sc-master-toggle__text">
				<span className="sc-master-toggle__label">
					{ enabled ? __( 'Plugin on', 'ecomdrama-side-cart' ) : __( 'Plugin off', 'ecomdrama-side-cart' ) }
				</span>
				<span className="sc-master-toggle__hint">
					{ enabled
						? __( 'Drawer is active on the site', 'ecomdrama-side-cart' )
						: __( 'Drawer is inactive on the site', 'ecomdrama-side-cart' ) }
				</span>
			</span>
		</div>
	);
}
