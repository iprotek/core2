import { createApp } from 'vue'
import XPanel from '../../components/manage/xrac/XPanel.vue'
import Swal from '../../components/common/Swal.vue'
import Modal from '../../components/common/Modal.vue'

createApp(XPanel, { initial_view: 'user-roles' })
    .component('swal', Swal)
    .component('modal-view', Modal)
    .mount('#main-content')
