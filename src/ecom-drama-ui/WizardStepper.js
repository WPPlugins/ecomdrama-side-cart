import './WizardStepper.css';

/**
 * Retoned replacement for WizardStepIndicator — same numbered-circle/line
 * design, styled against the EcomDrama Design System tokens.
 *
 * @param {Object} props
 * @param {Array<{id: string, label: string}>} props.steps
 * @param {number} props.currentIndex
 */
export default function WizardStepper( { steps, currentIndex } ) {
	return (
		<ol className="ed-wizard-steps">
			{ steps.map( ( step, index ) => (
				<li
					key={ step.id }
					className={ `ed-wizard-steps__item${ index === currentIndex ? ' is-current' : '' }${ index < currentIndex ? ' is-done' : '' }` }
				>
					<span className="ed-wizard-steps__index" aria-hidden="true">
						{ index < currentIndex ? '✓' : index + 1 }
					</span>
					<span className="ed-wizard-steps__label">{ step.label }</span>
				</li>
			) ) }
		</ol>
	);
}
