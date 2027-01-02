<template> 
    <div >
        <div v-if="hasLoaded && !disable_multi_branch" :class="'input-group '+input_size">
            <div class="input-group-text p-0 flex-grow-1" style="min-width:100px; width:300px;">
                <select2 :key="branchListVersion" :value="initialBranch"
                         url="/manage/xrac/branch/active-list" :query_filters="{select2:1}"
                         placeholder=" -- SELECT BRANCH -- " @selected="branchSelected" />
            </div>
            <span title="ID# of Branch" class="input-group-text text-primary rounded-0" >
                <b v-text="'#'+selected_branch_id"></b>
            </span>
            <span v-if="can_manage_branch" class="btn btn-default rounded-0" @click="modalBranchList()">
                <small title="Search" class="fa fa-list text-primary"></small>
            </span> 
        </div> 
    </div>
</template>

<script>
    import Select2Vue from '../../common/Select2.vue';
    export default {
        props:[ "theme_info", "group_id", "input_size", "is_system_select", "include_branches" ],
        components: { select2: Select2Vue },
        data: function () {
            return {    
                initialBranch:null,
                branchListVersion:0,
                selected_branch_id:1,
                isLoading:false,
                hasLoaded:false,
                disable_multi_branch:true,
                can_manage_branch:false
            }
        },
        methods: { 
            displayBranch(branch) {
                if (this.selected_branch_id == branch.id) return;
                this.selected_branch_id = branch.id;
                this.initialBranch = { id: branch.id, text: branch.text || branch.name };
                this.branchListVersion++;
            },
            branchSelected:function(branch){
                if(!branch || !branch.id || branch.id == this.selected_branch_id)
                    return;
                this.selected_branch_id = branch.id;
                this.selection_changed();
            },
            selection_changed:function(){
                //this.selected_branch_id
                this.$emit('selection_changed', this.selected_branch_id);
                if(this.is_system_select){
                    WebRequest2('POST', '/manage/xrac/branch/select-branch', JSON.stringify({branch_id: this.selected_branch_id})).then(resp=>{
                        resp.json().then(data=>{
                            if(data.status == 1){
                                setTimeout(()=>{
                                    window.location.reload();
                                }, 500);
                            }
                        });
                    });
                }
            },
            modalBranchList:function(){
                return window.ModalBranchView.show();
            },
            queryString:function(params={}){ 
                var queryString = Object.keys(params).map(function(key) {
                    return key + '=' + params[key]
                }).join('&');
                return queryString;
            },
            loadActiveBranches:function(){
                var vm = this;
                vm.isLoading = true;
                WebRequest2('GET', '/manage/xrac/branch/active-list' + (this.include_branches ? '' : '?selected_only=1')).then(resp=>{
                    vm.isLoading = false;
                    resp.json().then(data=>{
                        //console.log("Branch Data", data);
                        vm.can_manage_branch = data.can_manage_branch;
                        const selected = data.list.find(branch=>branch.id == data.selected_id);
                        vm.initialBranch = selected ? {id:selected.id, text:selected.text || selected.name} : null;
                        vm.branchListVersion++;
                        vm.selected_branch_id = data.selected_id; 
                        vm.hasLoaded = true;
                        vm.disable_multi_branch = data.disable_multi_branch;
                        if (vm.include_branches) {
                            vm.$emit('branches_loaded', data.list, data.selected_id, data.disable_multi_branch);
                        } else if(vm.selected_branch_id)
                            vm.$emit('selection_changed', vm.selected_branch_id, data.disable_multi_branch);

                    })
                });
            }
        },
        mounted:function(){   
            this.loadActiveBranches();
        },
        updated:function(){

        }
    }
</script>
