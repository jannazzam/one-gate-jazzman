import './bootstrap';
import Alpine from 'alpinejs';
import { registerAlpineComponents } from './alpine';

registerAlpineComponents(Alpine);

window.Alpine = Alpine;
Alpine.start();
