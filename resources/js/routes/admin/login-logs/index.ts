import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../wayfinder'
/**
* @see \App\Core\Http\Controllers\Admin\LoginLogController::index
 * @see app/Core/Http/Controllers/Admin/LoginLogController.php:14
 * @route '/admin/login-logs'
 */
export const index = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

index.definition = {
    methods: ["get","head"],
    url: '/admin/login-logs',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Core\Http\Controllers\Admin\LoginLogController::index
 * @see app/Core/Http/Controllers/Admin/LoginLogController.php:14
 * @route '/admin/login-logs'
 */
index.url = (options?: RouteQueryOptions) => {
    return index.definition.url + queryParams(options)
}

/**
* @see \App\Core\Http\Controllers\Admin\LoginLogController::index
 * @see app/Core/Http/Controllers/Admin/LoginLogController.php:14
 * @route '/admin/login-logs'
 */
index.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})
/**
* @see \App\Core\Http\Controllers\Admin\LoginLogController::index
 * @see app/Core/Http/Controllers/Admin/LoginLogController.php:14
 * @route '/admin/login-logs'
 */
index.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: index.url(options),
    method: 'head',
})

    /**
* @see \App\Core\Http\Controllers\Admin\LoginLogController::index
 * @see app/Core/Http/Controllers/Admin/LoginLogController.php:14
 * @route '/admin/login-logs'
 */
    const indexForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
        action: index.url(options),
        method: 'get',
    })

            /**
* @see \App\Core\Http\Controllers\Admin\LoginLogController::index
 * @see app/Core/Http/Controllers/Admin/LoginLogController.php:14
 * @route '/admin/login-logs'
 */
        indexForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
            action: index.url(options),
            method: 'get',
        })
            /**
* @see \App\Core\Http\Controllers\Admin\LoginLogController::index
 * @see app/Core/Http/Controllers/Admin/LoginLogController.php:14
 * @route '/admin/login-logs'
 */
        indexForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
            action: index.url({
                        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
                            _method: 'HEAD',
                            ...(options?.query ?? options?.mergeQuery ?? {}),
                        }
                    }),
            method: 'get',
        })
    
    index.form = indexForm
/**
* @see \App\Core\Http\Controllers\Admin\LoginLogController::clear
 * @see app/Core/Http/Controllers/Admin/LoginLogController.php:50
 * @route '/admin/login-logs'
 */
export const clear = (options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: clear.url(options),
    method: 'delete',
})

clear.definition = {
    methods: ["delete"],
    url: '/admin/login-logs',
} satisfies RouteDefinition<["delete"]>

/**
* @see \App\Core\Http\Controllers\Admin\LoginLogController::clear
 * @see app/Core/Http/Controllers/Admin/LoginLogController.php:50
 * @route '/admin/login-logs'
 */
clear.url = (options?: RouteQueryOptions) => {
    return clear.definition.url + queryParams(options)
}

/**
* @see \App\Core\Http\Controllers\Admin\LoginLogController::clear
 * @see app/Core/Http/Controllers/Admin/LoginLogController.php:50
 * @route '/admin/login-logs'
 */
clear.delete = (options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: clear.url(options),
    method: 'delete',
})

    /**
* @see \App\Core\Http\Controllers\Admin\LoginLogController::clear
 * @see app/Core/Http/Controllers/Admin/LoginLogController.php:50
 * @route '/admin/login-logs'
 */
    const clearForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
        action: clear.url({
                    [options?.mergeQuery ? 'mergeQuery' : 'query']: {
                        _method: 'DELETE',
                        ...(options?.query ?? options?.mergeQuery ?? {}),
                    }
                }),
        method: 'post',
    })

            /**
* @see \App\Core\Http\Controllers\Admin\LoginLogController::clear
 * @see app/Core/Http/Controllers/Admin/LoginLogController.php:50
 * @route '/admin/login-logs'
 */
        clearForm.delete = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
            action: clear.url({
                        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
                            _method: 'DELETE',
                            ...(options?.query ?? options?.mergeQuery ?? {}),
                        }
                    }),
            method: 'post',
        })
    
    clear.form = clearForm
const loginLogs = {
    index: Object.assign(index, index),
clear: Object.assign(clear, clear),
}

export default loginLogs