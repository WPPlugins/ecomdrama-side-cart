import { createRoot } from '@wordpress/element';
import App from './app';
import '@ecom-drama-ui/app-shell.css';
import '@ecom-drama-ui/notice-theme.css';
import './style.css';

const mountNode = document.getElementById( 'sc-admin-app' );

if ( mountNode ) {
	createRoot( mountNode ).render( <App /> );
}
