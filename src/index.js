import { render } from '@wordpress/element';
import App from './App';
import './styles.css';

const container = document.getElementById('cintel-app');
if (container) {
    render(<App />, container);
}
