import Alpine from 'alpinejs';
import { chatRoom } from './chat';
import './echo';

Alpine.data('chatRoom', chatRoom);

window.Alpine = Alpine;

Alpine.start();
