/**
 * First we will load all of this project's JavaScript dependencies which
 * includes Vue and other libraries. It is a great starting point when
 * building robust, powerful web applications using Vue and Laravel.
 */

import { createApp } from 'vue'

/**
 * The following block of code may be used to automatically register your
 * Vue components. It will recursively scan this directory for the Vue
 * components and automatically register them with their "basename".
 *
 * Eg. ./components/ExampleComponent.vue -> <example-component></example-component>
 */

// const files = require.context('./', true, /\.vue$/i)
// files.keys().map(key => Vue.component(key.split('/').pop().split('.')[0], files(key).default))

//Vue.component('header-menus', require('./components/manage/HeaderMenu.vue').default);

import Swal from '../components/common/Swal.vue'
import ModalView from '../components/common/Modal.vue'
import AddEditTicketModal from '../components/manage/message/helpdesk/AddEditTicketModal.vue'
import HelpDeskTable from '../components/manage/message/helpdesk/HelpdeskTable.vue'
import HelpdeskNotification from '../components/manage/message/helpdesk/Helpdesk.vue'
import MessageContainer from '../components/manage/message/ChatBoxCointainer.vue'
import MessageNotification from '../components/manage/message/Message.vue'

/**
 * Next, we will create a fresh Vue application instance and attach it to
 * the page. Then, you may begin adding components to this application
 * or customize the JavaScript scaffolding to fit your unique needs.
 */
var body = document.querySelector('body');
var message_container = document.createElement('DIV');
message_container.id = "message-container";
message_container.innerHTML = "<message-container></message-container><div id='add-edit-ticket-modal'></div> <swal ></swal> ";
body.append(message_container);
message_container.classList.add("sticky-bottom");
message_container.classList.add("w-100");
message_container.setAttribute("style", "position: fixed; bottom: 0px; padding-right:70px; z-index:10000; pointer-events:none;");

//ADD Edit Ticket
const addEditTicket = createApp(AddEditTicketModal);
addEditTicket.component('swal', Swal)
addEditTicket.component('modal-view', ModalView);
addEditTicket.mount('#add-edit-ticket-modal')

//const props = JSON.parse(el.dataset.props)
const app = createApp(MessageNotification)
app.component('modal-view', ModalView)
app.component('swal', Swal)
app.component('helpdesk-table', HelpDeskTable)
app.component('message-container', MessageContainer)
app.mount('#message-container');

//HELPDESK APP
const app2 = createApp(HelpdeskNotification);
app2.component('swal', Swal)
app2.mount('#helpdesk-notification')



/*
 new Vue({
    el: '#message-el',
});
 new Vue({
    el: '#helpdesk-el',
});


new Vue({
    el: '#message-container',
});
*/





