<?php

namespace iProtek\Core\Helpers;
use Illuminate\Support\Facades\Session;
use App\Models\UserAdminCompany;
use DB;
use iProtek\Core\Models\Branch;
use iProtek\Xrac\Models\XuserRole;
use Illuminate\Support\Facades\Log;

class BranchSelectionHelper
{
 

    public static function get(){
        
        if(static::disable_multi_branch()){
            return 1;
        }


       $user = auth()->user();
       //return $suggestions;
       $branch_id = Session::get('branch-selection-id-'.$user->id);
       
       if(!$branch_id){
            //GET ALL Branches that is active
            if( $user->can('super-admin') ){
                //$companyDetail =  CompanyDetail::first();
                $branches = static::active_branches();


            }else{
                

            }
            $branches = static::active_branches();
            if( count($branches) > 0){
                //Log::error($branches);
                $branch_id = $branches[0]['id'];
                static::set($branch_id);
                return $branch_id;
            }
            //GET 1 as default
            return 1;
        }
        else{
            if(  $user->can('super-admin') ){
            } 
        }
        return $branch_id;

    }

    private static function get_user_default($user){
        
        if(static::disable_multi_branch()){
            return 1;
        }
        if(  $user->can('super-admin') ){

        }
        //return static::get();
    }

    public static function disable_multi_branch(){
    
        return config('iprotek.disable_multi_branch') &&  !in_array( strtolower( config('iprotek.disable_multi_branch') ), [ 'false', 'no'] );
    }

    public static function set( $id){

        if(static::disable_multi_branch()){
            return 1;
        }

        $user = auth()->user();
        if( $user->can('super-admin') ){
            Session::put('branch-selection-id-'.$user->id, $id );
        } 
        Session::put('branch-selection-id-'.$user->id, $id );
        return null; 

    }

    private static function allowedBranchIds($user){
        return XuserRole::where([
            "app_account_id"=>PayHttp::pay_account_id($user),
            "is_allowed"=>true
        ])->pluck('branch_id');
    }

    public static function searchActiveBranches($search, $selectedId=null){
        if(static::disable_multi_branch()){
            return [];
        }

        $query = Branch::on()->where('is_active', 1);
        $user = auth()->user();
        if(!$user->can('superadmin')){
            $query->whereIn('id', static::allowedBranchIds($user));
        }
        if($selectedId !== null){
            $query->whereKey($selectedId);
        }elseif($search !== ''){
            $query->where(function($match) use ($search){
                $match->where('name', 'like', '%'.str_replace(' ', '%', $search).'%');
                if(ctype_digit($search)){
                    $match->orWhere('id', $search);
                }
            });
        }
        $results = $query->orderBy('name')->get(['id', 'name as text']);
        // Only use the legacy default when there are no active branches at all.
        $name = 'DEFAULT COMPANY/BRANCH';
        if($results->isEmpty() && ($selectedId === null || $selectedId == 1)
            && ($search === '' || stripos($name, $search) !== false || $search === '1')
            && !Branch::on()->where('is_active', 1)->exists()){
            return [['id'=>1, 'text'=>$name]];
        }
        return $results;
    }

    public static function active_branches($user_admin=null){

        if(static::disable_multi_branch()){
            return [ [
                "id"=>1,
                "name"=>"DEFAULT COMPANY/BRANCH",
                "is_active"=>true]
            ];
        }

        $branchList = Branch::on();
        $branchList->where('is_active', 1);
        $branches = $branchList->get();
        if(count($branches) <= 0){
            return [ [
                "id"=>1,
                "name"=>"DEFAULT COMPANY/BRANCH",
                "is_active"=>true
            ]];
        }

        //IF CUSTOM $user_admin is null then this will focus on the current auth
        $user = $user_admin ?? auth()->user();
         
        if(!$user->can('superadmin')){
            //FILTER BRANCHES BASED ON ALLOWED ACCESS
            $allowBranchIds = static::allowedBranchIds($user)->all();
            
            //FILTERED BRANCHES
            $filterBranches = [];
            foreach($branches as $branch){
                if(in_array($branch->id, $allowBranchIds)){
                    $filterBranches[] = $branch;
                }
            }
            return $filterBranches;


        }
        return $branches;
    }
}
