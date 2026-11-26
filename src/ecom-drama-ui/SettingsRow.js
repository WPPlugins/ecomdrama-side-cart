import { useState } from '@wordpress/element';
import './SettingsRow.css';

/**
 * The atom of every settings screen: label + help text + optional info
 * tooltip on the left, a single control slot on the right.
 *
 * @param {Object} props
 * @param {string} props.label
 * @param {string} [props.help]
 * @param {string} [props.tooltip]
 * @param {import('@wordpress/element').ReactNode} props.control
 * @param {boolean} [props.isLast]  Drops the bottom border/padding for the last row in a group.
 */
export default function SettingsRow( { label, help, tooltip, control, isLast = false } ) {
	const [ showTip, setShowTip ] = useState( false );

	return (
		<div className={ `ed-settings-row${ isLast ? ' is-last' : '' }` }>
			<div className="ed-settings-row__text">
				<div className="ed-settings-row__label-line">
					<span className="ed-settings-row__label">{ label }</span>
					{ tooltip && (
						<span
							className="ed-settings-row__info"
							tabIndex={ 0 }
							onMouseEnter={ () => setShowTip( true ) }
							onMouseLeave={ () => setShowTip( false ) }
							onFocus={ () => setShowTip( true ) }
							onBlur={ () => setShowTip( false ) }
						>
							i
							{ showTip && <span className="ed-settings-row__tooltip">{ tooltip }</span> }
						</span>
					) }
				</div>
				{ help && <div className="ed-settings-row__help">{ help }</div> }
			</div>
			<div className="ed-settings-row__control">{ control }</div>
		</div>
	);
}
