import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../wayfinder'
/**
* @see \App\Http\Controllers\Admin\AdminAboutController::show
 * @see app/Http/Controllers/Admin/AdminAboutController.php:18
 * @route '/admin/about'
 */
export const show = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(options),
    method: 'get',
})

show.definition = {
    methods: ["get","head"],
    url: '/admin/about',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\Admin\AdminAboutController::show
 * @see app/Http/Controllers/Admin/AdminAboutController.php:18
 * @route '/admin/about'
 */
show.url = (options?: RouteQueryOptions) => {
    return show.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\Admin\AdminAboutController::show
 * @see app/Http/Controllers/Admin/AdminAboutController.php:18
 * @route '/admin/about'
 */
show.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(options),
    method: 'get',
})
/**
* @see \App\Http\Controllers\Admin\AdminAboutController::show
 * @see app/Http/Controllers/Admin/AdminAboutController.php:18
 * @route '/admin/about'
 */
show.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: show.url(options),
    method: 'head',
})

    /**
* @see \App\Http\Controllers\Admin\AdminAboutController::show
 * @see app/Http/Controllers/Admin/AdminAboutController.php:18
 * @route '/admin/about'
 */
    const showForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
        action: show.url(options),
        method: 'get',
    })

            /**
* @see \App\Http\Controllers\Admin\AdminAboutController::show
 * @see app/Http/Controllers/Admin/AdminAboutController.php:18
 * @route '/admin/about'
 */
        showForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
            action: show.url(options),
            method: 'get',
        })
            /**
* @see \App\Http\Controllers\Admin\AdminAboutController::show
 * @see app/Http/Controllers/Admin/AdminAboutController.php:18
 * @route '/admin/about'
 */
        showForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
            action: show.url({
                        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
                            _method: 'HEAD',
                            ...(options?.query ?? options?.mergeQuery ?? {}),
                        }
                    }),
            method: 'get',
        })
    
    show.form = showForm
const AdminAboutController = { show }

export default AdminAboutController