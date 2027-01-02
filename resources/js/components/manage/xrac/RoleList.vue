<template>
    <div>
        <div class="card">
            <div class="card-header">
                <label class="mb-0"> ROLES </label>
            </div> 
            <div v-if="!is_default_setting"> 
                    <label v-if="!disable_multi_branch" class="mb-0 mt-2 mx-2">Select Branch:</label>
                    <branch-selector ref="selector" :include_branches="true" @branches_loaded="branchesLoaded" :is_system_select="false" :input_size="'input-group-lg'" @selection_changed="branch_changed($event)" />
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
                            <switch2 v-model="allow_access" :disabled="!userReady || assignments[branch_id].saving" :off_color="'red'" @value_changed="allow_access_changed" />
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
                    <tr v-for="row in missingBranches" :key="'missing-'+row.branch_id">
                        <td colspan="4">
                            <label class="mb-0">
                                <input type="radio" checked disabled :value="row.xrole_id">
                                {{ roleList.find(role => role.id == row.xrole_id)?.name || 'Role #' + row.xrole_id }}
                            </label>
                            <switch2 :model-value="row.is_allowed" :disabled="true" />
                            <small class="d-block text-warning">Branch #{{ row.branch_id }} unavailable (read only)</small>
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
                            <input v-if="!multipleBranches" style="width:40px;min-width:20px;" :id="'role-'+role.id" :value="role.id" :class="'form-control '+(role.id == role_id ? 'is-valid':'' )" type="radio" :name="radioGroup"
                                    :checked="role_id == role.id" :disabled="!is_default_setting && !userReady"
                                    @change="selectRole(role.id)" />
                        </td>
                        <td colspan="2" >
                            <label class="mb-0" :for="multipleBranches ? radioId(branch_id, role.id) : 'role-'+role.id" v-text="role.name"></label>
                            <div>
                                <small  v-text="role.description" class="text-secondary" ></small>
                            </div>
                            <template v-if="multipleBranches">
                                <label v-for="branch in branches" :key="branch.id" class="d-block mb-0"
                                       :class="branch.id === branch_id ? 'text-primary' : 'font-weight-normal'">
                                    <input type="radio" :id="radioId(branch.id, role.id)"
                                           :name="radioGroup + '-' + branch.id" :value="role.id"
                                           :checked="assignedRole(branch.id) === Number(role.id)"
                                           :disabled="!assignments[branch.id]"
                                           @click="branch_changed(branch.id, role.id)">
                                    {{ branch.text || branch.name }}
                                </label>
                            </template>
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
            multipleBranches() {
                return !this.is_default_setting && this.branches.length > 1;
            },
            userReady() {
                return !!this.assignments[this.branch_id];
            },
            allow_access: {
                get() { return this.assignments[this.branch_id]?.allowed ?? false; },
                set(value) {
                    if (this.userReady) this.assignments[this.branch_id].allowed = value;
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
                assignments: {},
                missingBranches: [],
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
                console.log(this.role_id, this.roleList);
            },
            radioId(branch, role) {
                return this.radioGroup + '-' + branch + '-' + role;
            },
            assignedRole(branch) {
                return branch === this.branch_id ? this.role_id : this.assignments[branch]?.role;
            },
            branchesLoaded(list, selected, disabled) {
                this.disable_multi_branch = disabled;
                const branches = disabled ? [{ id: selected }] : list;
                this.branches = branches.map(b => ({ ...b, id: Number(b.id) })).filter(b => b.id > 0);
                this.branch_id = this.branches.find(b => b.id === Number(selected))?.id || this.branches[0]?.id || 0;
                this.loadUserBranchPositionAccess();
            },
            branch_changed(id, role) {
                const branch = this.branches.find(b => b.id === Number(id));
                if (!branch) return;
                this.branch_id = branch.id;
                this.$refs.selector.displayBranch(branch);
                this.$emit('branch_changed', branch.id);
                this.selectRole(role ?? this.assignments[branch.id]?.role);
            },
            roleSaved(user, branch, role) {
                if (Number(user) === Number(this.app_user_id) && this.assignments[branch]) {
                    this.assignments[branch].role = Number(role);
                }
            },
            async allow_access_changed(is_allow) {
                const assignment = this.assignments[this.branch_id];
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
                this.assignments = {};
                this.missingBranches = [];
                this.loadError = false;
                this.selectRole(0);
                if (!this.app_user_id || this.is_default_setting) return;
                try {
                    const response = await WebRequest2('GET', '/manage/xrac/user-role/assignments/' + this.app_user_id);
                    if (!response.ok) throw new Error('Assignment request failed');
                    const data = await response.json();
                    if (version !== this.selectionVersion) return;
                    const byBranch = new Map(data.assignments.map(row => [Number(row.branch_id), row]));
                    const results = {};
                    for (const branch of this.branches) {
                        const saved = byBranch.get(branch.id);
                        results[branch.id] = {
                            role: Number(saved?.xrole_id) > 0 ? Number(saved.xrole_id) : 0,
                            allowed: Number(saved?.is_allowed) === 1,
                            saving: false
                        };
                    }
                    this.missingBranches = data.missing_branches;
                    this.assignments = results;
                    const assigned = this.branches.find(b => results[b.id].role);
                    this.branch_changed(results[this.branch_id]?.role ? this.branch_id : assigned?.id ?? this.branch_id);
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
