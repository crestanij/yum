import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../wayfinder'
/**
* @see \App\Http\Controllers\Admin\AdminLoginLogController::index
 * @see app/Http/Controllers/Admin/AdminLoginLogController.php:12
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
* @see \App\Http\Controllers\Admin\AdminLoginLogController::index
 * @see app/Http/Controllers/Admin/AdminLoginLogController.php:12
 * @route '/admin/login-logs'
 */
index.url = (options?: RouteQueryOptions) => {
    return index.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\AdminLoginLogController::index
 * @see app/Http/Controllers/Admin/AdminLoginLogController.php:12
 * @route '/admin/login-logs'
 */
index.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})
/**
* @see \App\Http\Controllers\Admin\AdminLoginLogController::index
 * @see app/Http/Controllers/Admin/AdminLoginLogController.php:12
 * @route '/admin/login-logs'
 */
index.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: index.url(options),
    method: 'head',
})

    /**
* @see \App\Http\Controllers\Admin\AdminLoginLogController::index
 * @see app/Http/Controllers/Admin/AdminLoginLogController.php:12
 * @route '/admin/login-logs'
 */
    const indexForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
        action: index.url(options),
        method: 'get',
    })

            /**
* @see \App\Http\Controllers\Admin\AdminLoginLogController::index
 * @see app/Http/Controllers/Admin/AdminLoginLogController.php:12
 * @route '/admin/login-logs'
 */
        indexForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
            action: index.url(options),
            method: 'get',
        })
            /**
* @see \App\Http\Controllers\Admin\AdminLoginLogController::index
 * @see app/Http/Controllers/Admin/AdminLoginLogController.php:12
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
const loginLogs = {
    index: Object.assign(index, index),
}

export default loginLogs