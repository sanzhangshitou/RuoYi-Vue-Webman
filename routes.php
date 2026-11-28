<?php

declare(strict_types=1);

use app\common\ApiResult;
use app\controller\common\CaptchaController;
use app\controller\common\CommonController;
use app\controller\monitor\SysLogininforController;
use app\controller\monitor\SysOperlogController;
use app\controller\monitor\SysUserOnlineController;
use app\controller\system\AuthController;
use app\controller\system\IndexController;
use app\controller\system\SysProfileController;
use app\controller\system\SysRegisterController;
use app\controller\system\SystemConfigController;
use app\controller\system\SystemDeptController;
use app\controller\system\SystemDictDataController;
use app\controller\system\SystemDictTypeController;
use app\controller\system\SystemMenuController;
use app\controller\system\SystemNoticeController;
use app\controller\system\SystemPostController;
use app\controller\system\SystemRoleController;
use app\controller\system\SystemUserController;
use app\middleware\AuthMiddleware;
use Webman\Route;

Route::disableDefaultRoute();

/*
|--------------------------------------------------------------------------
| 公开路由（无需鉴权）
|--------------------------------------------------------------------------
*/
Route::get('/', [IndexController::class, 'index']);
Route::get('/captchaImage', [CaptchaController::class, 'image']);
Route::post('/login', [AuthController::class, 'login']);
Route::post('/register', [SysRegisterController::class, 'register']);

/*
|--------------------------------------------------------------------------
| 鉴权路由
| 统一在最外层分组挂载 AuthMiddleware，中间件会递归应用到所有嵌套子分组，
| 因此内层各业务分组无需重复声明。
|--------------------------------------------------------------------------
*/
Route::group('', function () {
    // 会话 / 账户（根路径）
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/getInfo', [AuthController::class, 'getInfo']);
    Route::get('/getRouters', [AuthController::class, 'getRouters']);
    Route::post('/unlockscreen', [AuthController::class, 'unlockScreen']);

    // system 业务域
    Route::group('/system', function () {
        // 参数配置
        Route::group('/config', function () {
            Route::get('/list', [SystemConfigController::class, 'list']);
            Route::get('/configKey/{configKey}', [SystemConfigController::class, 'getConfigKey']);
            Route::get('/{configId:\d+}', [SystemConfigController::class, 'getInfo']);
            Route::post('', [SystemConfigController::class, 'add']);
            Route::post('/', [SystemConfigController::class, 'add']);
            Route::put('', [SystemConfigController::class, 'edit']);
            Route::put('/', [SystemConfigController::class, 'edit']);
            Route::delete('/refreshCache', [SystemConfigController::class, 'refreshCache']);
            Route::delete('/{configIds}', [SystemConfigController::class, 'remove']);
        });

        // 岗位管理
        Route::group('/post', function () {
            Route::get('/list', [SystemPostController::class, 'list']);
            Route::get('/optionselect', [SystemPostController::class, 'optionSelect']);
            Route::get('/{postId:\d+}', [SystemPostController::class, 'getInfo']);
            Route::post('', [SystemPostController::class, 'add']);
            Route::post('/', [SystemPostController::class, 'add']);
            Route::put('', [SystemPostController::class, 'edit']);
            Route::put('/', [SystemPostController::class, 'edit']);
            Route::delete('/{postIds}', [SystemPostController::class, 'remove']);
        });

        // 字典管理（type / data 二级嵌套）
        Route::group('/dict', function () {
            Route::group('/type', function () {
                Route::get('/list', [SystemDictTypeController::class, 'list']);
                Route::get('/optionselect', [SystemDictTypeController::class, 'optionSelect']);
                Route::get('/{dictId:\d+}', [SystemDictTypeController::class, 'getInfo']);
                Route::post('', [SystemDictTypeController::class, 'add']);
                Route::post('/', [SystemDictTypeController::class, 'add']);
                Route::put('', [SystemDictTypeController::class, 'edit']);
                Route::put('/', [SystemDictTypeController::class, 'edit']);
                Route::delete('/refreshCache', [SystemDictTypeController::class, 'refreshCache']);
                Route::delete('/{dictIds}', [SystemDictTypeController::class, 'remove']);
            });
            Route::group('/data', function () {
                Route::get('/list', [SystemDictDataController::class, 'list']);
                Route::get('/type/{dictType}', [SystemDictDataController::class, 'byType']);
                Route::get('/{dictCode:\d+}', [SystemDictDataController::class, 'getInfo']);
                Route::post('', [SystemDictDataController::class, 'add']);
                Route::post('/', [SystemDictDataController::class, 'add']);
                Route::put('', [SystemDictDataController::class, 'edit']);
                Route::put('/', [SystemDictDataController::class, 'edit']);
                Route::delete('/{dictCodes}', [SystemDictDataController::class, 'remove']);
            });
        });

        // 通知公告
        Route::group('/notice', function () {
            Route::get('/list', [SystemNoticeController::class, 'list']);
            Route::get('/listTop', [SystemNoticeController::class, 'listTop']);
            Route::get('/readUsers/list', [SystemNoticeController::class, 'readUsers']);
            Route::get('/{noticeId:\d+}', [SystemNoticeController::class, 'getInfo']);
            Route::post('/markRead', [SystemNoticeController::class, 'markRead']);
            Route::post('/markReadAll', [SystemNoticeController::class, 'markReadAll']);
            Route::post('', [SystemNoticeController::class, 'add']);
            Route::post('/', [SystemNoticeController::class, 'add']);
            Route::put('', [SystemNoticeController::class, 'edit']);
            Route::put('/', [SystemNoticeController::class, 'edit']);
            Route::delete('/{noticeIds}', [SystemNoticeController::class, 'remove']);
        });

        // 部门管理
        Route::group('/dept', function () {
            Route::get('/list', [SystemDeptController::class, 'list']);
            Route::get('/list/exclude/{deptId:\d+}', [SystemDeptController::class, 'excludeChild']);
            Route::get('/{deptId:\d+}', [SystemDeptController::class, 'getInfo']);
            Route::post('', [SystemDeptController::class, 'add']);
            Route::post('/', [SystemDeptController::class, 'add']);
            Route::put('/updateSort', [SystemDeptController::class, 'updateSort']);
            Route::put('', [SystemDeptController::class, 'edit']);
            Route::put('/', [SystemDeptController::class, 'edit']);
            Route::delete('/{deptId:\d+}', [SystemDeptController::class, 'remove']);
        });

        // 菜单管理
        Route::group('/menu', function () {
            Route::get('/list', [SystemMenuController::class, 'list']);
            Route::get('/treeselect', [SystemMenuController::class, 'treeSelect']);
            Route::get('/roleMenuTreeselect/{roleId:\d+}', [SystemMenuController::class, 'roleMenuTreeSelect']);
            Route::get('/{menuId:\d+}', [SystemMenuController::class, 'getInfo']);
            Route::post('', [SystemMenuController::class, 'add']);
            Route::post('/', [SystemMenuController::class, 'add']);
            Route::put('/updateSort', [SystemMenuController::class, 'updateSort']);
            Route::put('', [SystemMenuController::class, 'edit']);
            Route::put('/', [SystemMenuController::class, 'edit']);
            Route::delete('/{menuId:\d+}', [SystemMenuController::class, 'remove']);
        });

        // 角色管理
        Route::group('/role', function () {
            Route::get('/list', [SystemRoleController::class, 'list']);
            Route::get('/optionselect', [SystemRoleController::class, 'optionSelect']);
            Route::get('/authUser/allocatedList', [SystemRoleController::class, 'allocatedList']);
            Route::get('/authUser/unallocatedList', [SystemRoleController::class, 'unallocatedList']);
            Route::get('/deptTree/{roleId:\d+}', [SystemRoleController::class, 'deptTree']);
            Route::get('/{roleId:\d+}', [SystemRoleController::class, 'getInfo']);
            Route::put('/authUser/cancel', [SystemRoleController::class, 'cancel']);
            Route::put('/authUser/cancelAll', [SystemRoleController::class, 'cancelAll']);
            Route::put('/authUser/selectAll', [SystemRoleController::class, 'selectAll']);
            Route::put('/dataScope', [SystemRoleController::class, 'dataScope']);
            Route::put('/changeStatus', [SystemRoleController::class, 'changeStatus']);
            Route::post('', [SystemRoleController::class, 'add']);
            Route::post('/', [SystemRoleController::class, 'add']);
            Route::put('', [SystemRoleController::class, 'edit']);
            Route::put('/', [SystemRoleController::class, 'edit']);
            Route::delete('/{roleIds}', [SystemRoleController::class, 'remove']);
        });

        // 用户管理（含个人中心 profile 二级嵌套）
        Route::group('/user', function () {
            Route::group('/profile', function () {
                Route::get('', [SysProfileController::class, 'profile']);
                Route::get('/', [SysProfileController::class, 'profile']);
                Route::put('', [SysProfileController::class, 'updateProfile']);
                Route::put('/', [SysProfileController::class, 'updateProfile']);
                Route::put('/updatePwd', [SysProfileController::class, 'updatePassword']);
                Route::post('/avatar', [SysProfileController::class, 'avatar']);
            });
            Route::get('/list', [SystemUserController::class, 'list']);
            Route::get('/deptTree', [SystemUserController::class, 'deptTree']);
            Route::get('/authRole/{userId:\d+}', [SystemUserController::class, 'authRole']);
            Route::get('/{userId:\d+}', [SystemUserController::class, 'getInfo']);
            Route::get('', [SystemUserController::class, 'getInfo']);
            Route::get('/', [SystemUserController::class, 'getInfo']);
            Route::put('/resetPwd', [SystemUserController::class, 'resetPassword']);
            Route::put('/changeStatus', [SystemUserController::class, 'changeStatus']);
            Route::put('/authRole', [SystemUserController::class, 'authorizeRole']);
            Route::post('', [SystemUserController::class, 'add']);
            Route::post('/', [SystemUserController::class, 'add']);
            Route::put('', [SystemUserController::class, 'edit']);
            Route::put('/', [SystemUserController::class, 'edit']);
            Route::delete('/{userIds}', [SystemUserController::class, 'remove']);
        });
    });

    // common 通用能力域
    Route::group('/common', function () {
        Route::post('/upload', [CommonController::class, 'upload']);
        Route::post('/uploads', [CommonController::class, 'uploads']);
        Route::get('/download', [CommonController::class, 'download']);
        Route::get('/download/resource', [CommonController::class, 'resource']);
    });

    // monitor 监控域（按子模块嵌套）
    Route::group('/monitor', function () {
        Route::group('/logininfor', function () {
            Route::get('/list', [SysLogininforController::class, 'list']);
            Route::delete('/clean', [SysLogininforController::class, 'clean']);
            Route::delete('/{infoIds}', [SysLogininforController::class, 'remove']);
            Route::get('/unlock/{userName}', [SysLogininforController::class, 'unlock']);
        });
        Route::group('/online', function () {
            Route::get('/list', [SysUserOnlineController::class, 'list']);
            Route::delete('/{tokenId}', [SysUserOnlineController::class, 'forceLogout']);
        });
        Route::group('/operlog', function () {
            Route::get('/list', [SysOperlogController::class, 'list']);
            Route::delete('/clean', [SysOperlogController::class, 'clean']);
            Route::delete('/{operIds}', [SysOperlogController::class, 'remove']);
        });
    });
})->middleware([AuthMiddleware::class]);

Route::fallback(static function () {
    return json(ApiResult::error('请求地址不存在', 404));
});
