<template>
    <div class="row">
        <div :class="is_default_setting? 'col-sm-4':'col-sm-3'">
            <role-menu :key="role_id" :theme_info="theme_info" :group_id="group_id" :is_default_setting="is_default_setting" :app_account_id="app_account_id" :role_id="role_id" />
        </div>
        <div :class="is_default_setting? 'col-sm-8':'col-sm-9'">
            <div class="card">
                <table class="table m-0">
                    <thead class="sticky-top text-nowrap" style="background-color:white;  box-shadow: gray 0px 1px 0px;">
                        <tr>
                            <th style="width: 50px;"></th>
                            <th style="width: 50px;"></th>
                            <th>CONTROL ACCESS</th> 
                            <th v-if="is_default_setting" @click="$refs.save_role_default.submit() " :class=" is_default_setting ? 'btn btn-outline-primary btn-lg text-sm':'text-sm'" style="border-radius:0px;">
                                <div >  
                                    <web-submit :key="context" ref="save_role_default" :action="updateRoleAccess" :icon_class="'fa fa-save'" :label="'SAVE ROLE DEFAULTS'" :timeout="3000" />
                                </div>
                            </th>
                            <th v-else  @click="$refs.save_role_default.submit()" :class="'btn btn-outline-primary btn-lg text-sm'" style="border-radius:0px;">
                                <div >  
                                    <web-submit :key="context" ref="save_role_default" :action="updateRoleAccess" :icon_class="'fa fa-save'" :label="'SAVE USER ROLE'" :timeout="3000" />
                                </div>
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-if="!is_default_setting">
                            <td colspan="4">
                                <switch2 :disabled="!ready" v-model="isDefault" @value_changed="isDefault && loadPermissions()" />
                                <label class="mb-0" v-if="isDefault"> IS DEFAULT? </label>
                                <label class="mb-0 text-danger" v-else> CUSTOMIZE </label>
                                <button v-if="!app_account_id" class="float-right btn btn-outline-primary rounded-0" @click="$refs.control_policy.show(isDefault)">
                                    SET DEFAULT POLICY CONTROL
                                </button>
                                <button v-else class="float-right btn btn-outline-primary rounded-0" @click="$refs.control_policy.show(isDefault)">
                                    SET USER POLICY CONTROL
                                </button>
                            </td>
                        </tr>
                        <tr v-else>
                            <td colspan="4">
                                <button class="float-right btn btn-outline-primary rounded-0" @click="$refs.control_policy.show(isDefault)">
                                    ACCOUNT POLICY CONTROL
                                </button>
                            </td>
                        </tr>

                        <template  v-for="(control,rowIndex) in controlAccessList"  v-bind:key="'row-control-'+control.id+'-'+rowIndex"> 
                            <tr>
                                <td class="text-center" style="min-width:10px;">
                                    <!-- <switch2 /> 
                                    <span class="fa fa-circle float-right text-success mt-1"></span>-->
                                </td>
                                <td colspan="3" class="pl-0">
                                    <label class="text-lg text-info mb-0" :title="'['+control.name+']'"> {{ control.title }} </label>  
                                    <small class="text-secondary"> {{control.description}} </small>
                                </td> 
                            </tr> 
                            <tr v-for="(access, AccessIndex) in control.accesses" v-bind:key="'row-access-'+control.id+'-'+rowIndex+'-'+access.id+'-'+AccessIndex">
                                <td></td>
                                <td class="text-center ml-2" >
                                    <switch2 :disabled="!ready" v-model="access.is_allow" />
                                </td>
                                <td colspan="2" :title="'['+control.name+':'+access.name+']'">
                                    <b class="text-success"> {{ access.title }} </b>  
                                    <small class="text-secondary">{{ access.description }} </small>
                                </td> 
                            </tr>  
                        </template>
                    </tbody>
                </table>
            </div>
        </div>
        <control-policy :branch_id="branch_id" ref="control_policy" :app_account_id="app_account_id" :group_id="group_id" :role_id="role_id" :theme_info="theme_info"  />
    </div>
</template>

<script>
    import BoostrapSwitch2Vue from '../../common/BoostrapSwitch2.vue';
    import WebSubmitVue from '../../common/WebSubmit.vue';
    import ControlPolicyVue from './modals/ModalPolicyControl.vue';
    import RoleMenuAccessListVue from './RoleMenuAccessList.vue';
    export default {
        props:[ "theme_info", "group_id", "is_default_setting", "role_id", "app_account_id", "branch_id"],
        components: {
            "switch2":BoostrapSwitch2Vue,
            "role-menu":RoleMenuAccessListVue,
            "web-submit":WebSubmitVue,
            "control-policy":ControlPolicyVue
        },
        computed: {
            context() {
                return [this.is_default_setting, this.branch_id, this.app_account_id, this.role_id].join(':');
            }
        },
        watch: {
            context() {
                this.loadPermissions(true);
            }
        },
        data() {
            return {
                controlAccessList: [],
                accessList: null,
                ready: false,
                isDefault: true,
                disposed: false,
                version: 0
            };
        },
        methods: {
            async read(url) {
                const response = await WebRequest2('GET', '/manage/xrac/' + url);
                if (!response.ok) throw new Error('Unable to load role access');
                return response.json();
            },
            async loadControlAccess() {
                try {
                    const controls = await this.read('control-access/list');
                    if (this.disposed) return;
                    this.controlAccessList = controls;
                    this.accessList = controls.flatMap(control => control.accesses);
                    this.loadPermissions(true);
                } catch {
                    this.ready = false;
                }
            },
            async loadPermissions(refreshMode = false) {
                const version = ++this.version;
                this.ready = false;
                if (!this.accessList) return;
                this.accessList.forEach(access => access.is_allow = false);
                if (!this.role_id || (!this.is_default_setting && (!this.app_account_id || !this.branch_id))) return;
                try {
                    let url = 'control-access/allowed-default-role-list/' + this.role_id;
                    if (!this.is_default_setting) {
                        if (refreshMode) {
                            const user = await this.read('user-role/role-info/'+this.branch_id+'/'+this.app_account_id);
                            if (version !== this.version) return;
                            this.isDefault = Number(user?.is_default ?? 1) === 1;
                        }
                        const query = new URLSearchParams({
                            role_id: this.role_id,
                            app_account_id: this.app_account_id,
                            is_default: this.isDefault ? 1 : 0,
                            is_default_force: refreshMode ? 1 : 0
                        });
                        url = 'user-role/branch-access-list/' + this.branch_id + '?' + query;
                    }
                    const rows = await this.read(url);
                    if (version !== this.version) return;
                    const allowed = new Set(rows.map(row => String(row.xcontrol_access_id)));
                    this.accessList.forEach(access => access.is_allow = allowed.has(String(access.id)));
                    this.ready = true;
                } catch {
                    // Never save an empty permission list after a failed read.
                    if (version === this.version) this.ready = false;
                }
            },
            updateRoleAccess:function(){
                if (!this.ready) return;
                const ids = this.accessList.filter(access => access.is_allow).map(access => access.id);
                const url = this.is_default_setting
                    ? '/manage/xrac/control-access/update-default-role-access-list/' + this.role_id
                    : '/manage/xrac/user-role/branch-access-list/' + this.branch_id;
                const payload = this.is_default_setting ? { allow_access_list: ids } : {
                    role_id: this.role_id,
                    app_account_id: this.app_account_id,
                    accessIds: ids,
                    is_default: this.isDefault
                };
                const branch = this.branch_id;
                return WebRequest2('POST', url, JSON.stringify(payload))
                    .then(response => response.ok ? response.json() : null)
                    .then(data => {
                        if (payload.app_account_id && Number(data?.status) === 1) {
                            this.$emit('role_saved', payload.app_account_id, branch, payload.role_id);
                        }
                        return data;
                    })
                    .catch(() => ({ status: 0, message: 'Unable to save role access' }));
            }
        },
        mounted:function(){
            this.loadControlAccess();
        },
        beforeUnmount() {
            this.disposed = true;
            this.version++;
        }
    }
</script>
