<template>
    <div>
        <div class="card">
            <div class="card-header">
                <label class="mb-0"> ROLES </label>
            </div> 
            <div v-if="!is_default_setting"> 
                    <label v-if="!disable_multi_branch" class="mb-0 mt-2 mx-2">Select Branch:</label>
                    <branch-selector :include_branches="true" @branches_loaded="branchesLoaded" :is_system_select="false" :input_size="'input-group-lg'" @selection_changed="branch_changed($event)" />
           </div>
            <div v-else>
                <button class="btn btn-outline-success float-right" style="border-radius:0px;" title="Sync roles" @click="$refs.sync_roles.submit()">
                    <web-submit ref="sync_roles" :action="syncRoles" :icon_class="'fa fa-refresh'" :label="'SYNC'" :timeout="3000" />
                </button>
                <button class="btn btn-outline-primary float-right" style="border-radius:0px;" @click="$refs.modal_role.show()">
                    <span class="fa fa-plus"></span> ADD ROLE
                </button>
            </div>
            <table class="table m-0">
                <thead>
                    <tr>
                        <th class="text-center">#</th>
                        <th style="width:20px;min-width:40px;"></th>
                        <th>Name</th>
                        <th></th>
                        <th v-if="is_default_setting" style="width:80px;" class="text-center text-nowrap">Users
                            <small class="text-nowrap">
                                 (<span class="fa fa-question text-secondary" title="Number of users assigned to this role."></span>)
                            </small>
                        </th>
                        <th v-if="is_default_setting" style="width:100px;" class="text-center">Is Active</th>
                        <th v-if="is_default_setting"  style="width:30px;"></th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-if="!is_default_setting"> 
                        <td colspan="2" class="text-center px-0">
                            <switch2 v-model="allow_access" :disabled="!userReady || assignment.saving" :off_color="'red'" @value_changed="allow_access_changed" />
                        </td>
                        <td colspan="2">
                            <code v-if="!allow_access"> - NO ACCESS - </code>
                            <label class="text-primary" v-else>GRANT ACCESS</label>
                            <div>
                                <small v-if="!allow_access" class="text-secondary" > Disallow user to have access on selected branch. </small>
                                <small v-else> Granting access based on role in a selected branch. </small>
                            </div>
                        </td>
                    </tr>
                    <tr v-if="loadError">
                        <td colspan="4" class="text-danger">
                            Couldn't load role assignments.
                            <button class="btn btn-link btn-sm" @click="loadUserBranchPositionAccess()">Retry</button>
                        </td>
                    </tr>
                    <tr v-if="isLoading">
                        <td :colspan="is_default_setting ? 7: 4"  class="text-center">
                            <code> Loading Roles</code>
                        </td>
                    </tr>
                    <tr v-else-if="roleList.length == 0">
                        <td :colspan="is_default_setting ? 7: 4"  class="text-center">
                            <code> No Role Found. </code>
                        </td>
                    </tr>
                    <tr v-for="role in roleList" :key="role.id">
                        <th class="text-center" v-text="role.id"></th>
                        <td class="text-center px-0">
                            <input style="width:40px;min-width:20px;" :id="'role-'+role.id" :value="role.id" :class="'form-control '+(role.id == role_id ? 'is-valid':'' )" type="radio" :name="radioGroup"
                                    :checked="role_id == role.id" :disabled="!is_default_setting && !userReady"
                                    @change="selectRole(role.id)" />
                        </td>
                        <td colspan="2" >
                            <label class="mb-0" :for="'role-'+role.id" v-text="role.name"></label>
                            <div>
                                <small  v-text="role.description" class="text-secondary" ></small>
                            </div>
                        </td>
                        <th v-if="is_default_setting" class="text-center">
                            <code>-N/A-</code>
                        </th>
                        <td v-if="is_default_setting" class="text-center">
                            <label v-if="role.is_active" class="text-success">YES</label>
                            <label v-else class="text-danger">NO</label>
                        </td>
                        <td v-if="is_default_setting" class="text-center" >
                            <button class="btn btn-outline-warning float-right" style="border-radius:0px;" @click="$refs.modal_role.show(role.id, role)">
                                <span class="fa fa-edit"></span>
                            </button>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div> 
        <modal-role ref="modal_role" @modal_updated="loadRoles()" />
    </div>
</template>

<script> 
    import { getCurrentInstance } from 'vue';
    import BoostrapSwitch2Vue from '../../common/BoostrapSwitch2.vue';
    import WebSubmitVue from '../../common/WebSubmit.vue';
    import BranchSelectorVue from './BranchSelector.vue';
    import ModalAddEditRoleVue from './modals/ModalAddEditRole.vue';
    export default {
        props:[ "app_user_id", "is_default_setting", "group_id", "theme_info" ],
        components: {  
            "switch2":BoostrapSwitch2Vue,
            "branch-selector":BranchSelectorVue,
            "modal-role":ModalAddEditRoleVue,
            "web-submit":WebSubmitVue
        },
        computed: {
            userReady() {
                return !!this.branch_id && !!this.assignment;
            },
            allow_access: {
                get() { return this.assignment?.allowed ?? false; },
                set(value) {
                    if (this.userReady) this.assignment.allowed = value;
                }
            }
        },
        watch: { 
            app_user_id(val){
                if(this.is_default_setting) return;
                this.loadUserBranchPositionAccess();
            }
        },
        data: function () {
            return { 
                radioGroup: 'role-selection-' + getCurrentInstance().uid,
                branches: [],
                assignment: null,
                loadError: false,
                roleList:[],
                isLoading:false,
                role_id:0,
                branch_id:0,
                selectionVersion:0,
                disable_multi_branch:true
            }
        },
        methods: { 
            selectRole(id) {
            
                this.role_id = Number(id) > 0 ? Number(id) : 0;
                this.$emit('selection_changed', this.role_id);
                //console.log(this.role_id, this.roleList);
            },
            branchesLoaded(list, selected, disabled) {
                this.disable_multi_branch = disabled;
                this.branches = disabled ? [Number(selected)] : list.map(branch => Number(branch.id));
                this.branch_changed(selected);
            },
            branch_changed(id) {
                this.branch_id = this.branches.includes(Number(id)) ? Number(id) : 0;
                this.$emit('branch_changed', this.branch_id);
                this.loadUserBranchPositionAccess();
            },
            roleSaved(user, branch, role) {
                if (Number(user) === Number(this.app_user_id) && Number(branch) === this.branch_id && this.userReady) {
                    this.assignment.role = Number(role);
                }
            },
            async allow_access_changed(is_allow) {
                const assignment = this.assignment;
                if (!assignment || assignment.saving || this.is_default_setting) return;
                assignment.saving = true;
                try {
                    const resp = await WebRequest2('POST', '/manage/xrac/user-role/set-branch-role', JSON.stringify({
                        branch_id: this.branch_id,
                        app_account_id: this.app_user_id,
                        is_allowed: is_allow
                    }));
                    const data = await resp.json();
                    if (!resp.ok || Number(data.status) !== 1) throw new Error('Branch access update failed');
                    assignment.allowed = Number(data.user_role.is_allowed) === 1;
                } catch {
                    assignment.allowed = !is_allow;
                } finally {
                    assignment.saving = false;
                }
            },
            syncRoles:function(){
                var  vm = this;
                return WebRequest2('GET', '/manage/xrac/role/sync-roles').then(resp=>{
                    return  resp.json().then(data=>{
                        vm.loadRoles();
                        return data;
                    })
                })
            },
            modalBranch:function(){
                window.ModalBranchView.show();
            },
            queryString:function(params={}){ 
                var queryString = Object.keys(params).map(function(key) {
                    return key + '=' + params[key]
                }).join('&');
                return queryString;
            },
            async loadRoles() {
                this.isLoading = true;
                try {
                    const resp = await WebRequest2('GET', '/manage/xrac/role/list');
                    this.roleList = resp.ok ? await resp.json() : [];
                } catch {
                    this.roleList = [];
                } finally {
                    this.isLoading = false;
                }
            },
            async loadUserBranchPositionAccess() {
                const version = ++this.selectionVersion;
                this.assignment = null;
                this.loadError = false;
                this.selectRole(0);
                if (!this.app_user_id || !this.branch_id || this.is_default_setting) return;
                try {
                    const response = await WebRequest2('GET', '/manage/xrac/user-role/role-info/' + this.branch_id + '/' + this.app_user_id);
                    if (!response.ok) throw new Error('Assignment request failed');
                    const saved = await response.json();
                    if (version !== this.selectionVersion) return;
                    this.assignment = {
                        role: Number(saved?.xrole_id) > 0 ? Number(saved.xrole_id) : 0,
                        allowed: Number(saved?.is_allowed) === 1,
                        saving: false
                    };
                    this.selectRole(this.assignment.role);
                    //console.log(this.assignment);
                } catch {
                    if (version === this.selectionVersion) this.loadError = true;
                }
            }
        },
        mounted() {
            this.loadRoles();
        },
        beforeUnmount() {
            this.selectionVersion++;
        }
    }
</script>
