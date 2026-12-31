import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../wayfinder'
/**
* @see \App\Core\Http\Controllers\Admin\SystemController::index
 * @see app/Core/Http/Controllers/Admin/SystemController.php:16
 * @route '/admin/system'
 */
export const index = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

index.definition = {
    methods: ["get","head"],
    url: '/admin/system',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Core\Http\Controllers\Admin\SystemController::index
 * @see app/Core/Http/Controllers/Admin/SystemController.php:16
 * @route '/admin/system'
 */
index.url = (options?: RouteQueryOptions) => {
    return index.definition.url + queryParams(options)
}

/**
* @see \App\Core\Http\Controllers\Admin\SystemController::index
 * @see app/Core/Http/Controllers/Admin/SystemController.php:16
 * @route '/admin/system'
 */
index.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})
/**
* @see \App\Core\Http\Controllers\Admin\SystemController::index
 * @see app/Core/Http/Controllers/Admin/SystemController.php:16
 * @route '/admin/system'
 */
index.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: index.url(options),
    method: 'head',
})

    /**
* @see \App\Core\Http\Controllers\Admin\SystemController::index
 * @see app/Core/Http/Controllers/Admin/SystemController.php:16
 * @route '/admin/system'
 */
    const indexForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
        action: index.url(options),
        method: 'get',
    })

            /**
* @see \App\Core\Http\Controllers\Admin\SystemController::index
 * @see app/Core/Http/Controllers/Admin/SystemController.php:16
 * @route '/admin/system'
 */
        indexForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
            action: index.url(options),
            method: 'get',
        })
            /**
* @see \App\Core\Http\Controllers\Admin\SystemController::index
 * @see app/Core/Http/Controllers/Admin/SystemController.php:16
 * @route '/admin/system'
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
* @see \App\Core\Http\Controllers\Admin\SystemController::retryAll
 * @see app/Core/Http/Controllers/Admin/SystemController.php:35
 * @route '/admin/system/failed-jobs/retry-all'
 */
export const retryAll = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: retryAll.url(options),
    method: 'post',
})

retryAll.definition = {
    methods: ["post"],
    url: '/admin/system/failed-jobs/retry-all',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Core\Http\Controllers\Admin\SystemController::retryAll
 * @see app/Core/Http/Controllers/Admin/SystemController.php:35
 * @route '/admin/system/failed-jobs/retry-all'
 */
retryAll.url = (options?: RouteQueryOptions) => {
    return retryAll.definition.url + queryParams(options)
}

/**
* @see \App\Core\Http\Controllers\Admin\SystemController::retryAll
 * @see app/Core/Http/Controllers/Admin/SystemController.php:35
 * @route '/admin/system/failed-jobs/retry-all'
 */
retryAll.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: retryAll.url(options),
    method: 'post',
})

    /**
* @see \App\Core\Http\Controllers\Admin\SystemController::retryAll
 * @see app/Core/Http/Controllers/Admin/SystemController.php:35
 * @route '/admin/system/failed-jobs/retry-all'
 */
    const retryAllForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
        action: retryAll.url(options),
        method: 'post',
    })

            /**
* @see \App\Core\Http\Controllers\Admin\SystemController::retryAll
 * @see app/Core/Http/Controllers/Admin/SystemController.php:35
 * @route '/admin/system/failed-jobs/retry-all'
 */
        retryAllForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
            action: retryAll.url(options),
            method: 'post',
        })
    
    retryAll.form = retryAllForm
/**
* @see \App\Core\Http\Controllers\Admin\SystemController::retryJob
 * @see app/Core/Http/Controllers/Admin/SystemController.php:24
 * @route '/admin/system/failed-jobs/{id}/retry'
 */
export const retryJob = (args: { id: string | number } | [id: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: retryJob.url(args, options),
    method: 'post',
})

retryJob.definition = {
    methods: ["post"],
    url: '/admin/system/failed-jobs/{id}/retry',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Core\Http\Controllers\Admin\SystemController::retryJob
 * @see app/Core/Http/Controllers/Admin/SystemController.php:24
 * @route '/admin/system/failed-jobs/{id}/retry'
 */
retryJob.url = (args: { id: string | number } | [id: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { id: args }
    }

    
    if (Array.isArray(args)) {
        args = {
                    id: args[0],
                }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
                        id: args.id,
                }

    return retryJob.definition.url
            .replace('{id}', parsedArgs.id.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Core\Http\Controllers\Admin\SystemController::retryJob
 * @see app/Core/Http/Controllers/Admin/SystemController.php:24
 * @route '/admin/system/failed-jobs/{id}/retry'
 */
retryJob.post = (args: { id: string | number } | [id: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: retryJob.url(args, options),
    method: 'post',
})

    /**
* @see \App\Core\Http\Controllers\Admin\SystemController::retryJob
 * @see app/Core/Http/Controllers/Admin/SystemController.php:24
 * @route '/admin/system/failed-jobs/{id}/retry'
 */
    const retryJobForm = (args: { id: string | number } | [id: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
        action: retryJob.url(args, options),
        method: 'post',
    })

            /**
* @see \App\Core\Http\Controllers\Admin\SystemController::retryJob
 * @see app/Core/Http/Controllers/Admin/SystemController.php:24
 * @route '/admin/system/failed-jobs/{id}/retry'
 */
        retryJobForm.post = (args: { id: string | number } | [id: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
            action: retryJob.url(args, options),
            method: 'post',
        })
    
    retryJob.form = retryJobForm
/**
* @see \App\Core\Http\Controllers\Admin\SystemController::flushJobs
 * @see app/Core/Http/Controllers/Admin/SystemController.php:46
 * @route '/admin/system/failed-jobs'
 */
export const flushJobs = (options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: flushJobs.url(options),
    method: 'delete',
})

flushJobs.definition = {
    methods: ["delete"],
    url: '/admin/system/failed-jobs',
} satisfies RouteDefinition<["delete"]>

/**
* @see \App\Core\Http\Controllers\Admin\SystemController::flushJobs
 * @see app/Core/Http/Controllers/Admin/SystemController.php:46
 * @route '/admin/system/failed-jobs'
 */
flushJobs.url = (options?: RouteQueryOptions) => {
    return flushJobs.definition.url + queryParams(options)
}

/**
* @see \App\Core\Http\Controllers\Admin\SystemController::flushJobs
 * @see app/Core/Http/Controllers/Admin/SystemController.php:46
 * @route '/admin/system/failed-jobs'
 */
flushJobs.delete = (options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: flushJobs.url(options),
    method: 'delete',
})

    /**
* @see \App\Core\Http\Controllers\Admin\SystemController::flushJobs
 * @see app/Core/Http/Controllers/Admin/SystemController.php:46
 * @route '/admin/system/failed-jobs'
 */
    const flushJobsForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
        action: flushJobs.url({
                    [options?.mergeQuery ? 'mergeQuery' : 'query']: {
                        _method: 'DELETE',
                        ...(options?.query ?? options?.mergeQuery ?? {}),
                    }
                }),
        method: 'post',
    })

            /**
* @see \App\Core\Http\Controllers\Admin\SystemController::flushJobs
 * @see app/Core/Http/Controllers/Admin/SystemController.php:46
 * @route '/admin/system/failed-jobs'
 */
        flushJobsForm.delete = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
            action: flushJobs.url({
                        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
                            _method: 'DELETE',
                            ...(options?.query ?? options?.mergeQuery ?? {}),
                        }
                    }),
            method: 'post',
        })
    
    flushJobs.form = flushJobsForm
const system = {
    index: Object.assign(index, index),
retryAll: Object.assign(retryAll, retryAll),
retryJob: Object.assign(retryJob, retryJob),
flushJobs: Object.assign(flushJobs, flushJobs),
}

export default system