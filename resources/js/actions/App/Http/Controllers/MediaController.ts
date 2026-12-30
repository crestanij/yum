import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../wayfinder'
/**
* @see \App\Http\Controllers\MediaController::shared
 * @see app/Http/Controllers/MediaController.php:27
 * @route '/s/{token}/media/{path}'
 */
export const shared = (args: { token: string | number, path: string | number } | [token: string | number, path: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: shared.url(args, options),
    method: 'get',
})

shared.definition = {
    methods: ["get","head"],
    url: '/s/{token}/media/{path}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\MediaController::shared
 * @see app/Http/Controllers/MediaController.php:27
 * @route '/s/{token}/media/{path}'
 */
shared.url = (args: { token: string | number, path: string | number } | [token: string | number, path: string | number ], options?: RouteQueryOptions) => {
    if (Array.isArray(args)) {
        args = {
                    token: args[0],
                    path: args[1],
                }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
                        token: args.token,
                                path: args.path,
                }

    return shared.definition.url
            .replace('{token}', parsedArgs.token.toString())
            .replace('{path}', parsedArgs.path.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\MediaController::shared
 * @see app/Http/Controllers/MediaController.php:27
 * @route '/s/{token}/media/{path}'
 */
shared.get = (args: { token: string | number, path: string | number } | [token: string | number, path: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: shared.url(args, options),
    method: 'get',
})
/**
* @see \App\Http\Controllers\MediaController::shared
 * @see app/Http/Controllers/MediaController.php:27
 * @route '/s/{token}/media/{path}'
 */
shared.head = (args: { token: string | number, path: string | number } | [token: string | number, path: string | number ], options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: shared.url(args, options),
    method: 'head',
})

    /**
* @see \App\Http\Controllers\MediaController::shared
 * @see app/Http/Controllers/MediaController.php:27
 * @route '/s/{token}/media/{path}'
 */
    const sharedForm = (args: { token: string | number, path: string | number } | [token: string | number, path: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
        action: shared.url(args, options),
        method: 'get',
    })

            /**
* @see \App\Http\Controllers\MediaController::shared
 * @see app/Http/Controllers/MediaController.php:27
 * @route '/s/{token}/media/{path}'
 */
        sharedForm.get = (args: { token: string | number, path: string | number } | [token: string | number, path: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
            action: shared.url(args, options),
            method: 'get',
        })
            /**
* @see \App\Http\Controllers\MediaController::shared
 * @see app/Http/Controllers/MediaController.php:27
 * @route '/s/{token}/media/{path}'
 */
        sharedForm.head = (args: { token: string | number, path: string | number } | [token: string | number, path: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
            action: shared.url(args, {
                        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
                            _method: 'HEAD',
                            ...(options?.query ?? options?.mergeQuery ?? {}),
                        }
                    }),
            method: 'get',
        })
    
    shared.form = sharedForm
/**
* @see \App\Http\Controllers\MediaController::show
 * @see app/Http/Controllers/MediaController.php:11
 * @route '/media/{path}'
 */
export const show = (args: { path: string | number } | [path: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(args, options),
    method: 'get',
})

show.definition = {
    methods: ["get","head"],
    url: '/media/{path}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\MediaController::show
 * @see app/Http/Controllers/MediaController.php:11
 * @route '/media/{path}'
 */
show.url = (args: { path: string | number } | [path: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { path: args }
    }

    
    if (Array.isArray(args)) {
        args = {
                    path: args[0],
                }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
                        path: args.path,
                }

    return show.definition.url
            .replace('{path}', parsedArgs.path.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\MediaController::show
 * @see app/Http/Controllers/MediaController.php:11
 * @route '/media/{path}'
 */
show.get = (args: { path: string | number } | [path: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: show.url(args, options),
    method: 'get',
})
/**
* @see \App\Http\Controllers\MediaController::show
 * @see app/Http/Controllers/MediaController.php:11
 * @route '/media/{path}'
 */
show.head = (args: { path: string | number } | [path: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: show.url(args, options),
    method: 'head',
})

    /**
* @see \App\Http\Controllers\MediaController::show
 * @see app/Http/Controllers/MediaController.php:11
 * @route '/media/{path}'
 */
    const showForm = (args: { path: string | number } | [path: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
        action: show.url(args, options),
        method: 'get',
    })

            /**
* @see \App\Http\Controllers\MediaController::show
 * @see app/Http/Controllers/MediaController.php:11
 * @route '/media/{path}'
 */
        showForm.get = (args: { path: string | number } | [path: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
            action: show.url(args, options),
            method: 'get',
        })
            /**
* @see \App\Http\Controllers\MediaController::show
 * @see app/Http/Controllers/MediaController.php:11
 * @route '/media/{path}'
 */
        showForm.head = (args: { path: string | number } | [path: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
            action: show.url(args, {
                        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
                            _method: 'HEAD',
                            ...(options?.query ?? options?.mergeQuery ?? {}),
                        }
                    }),
            method: 'get',
        })
    
    show.form = showForm
const MediaController = { shared, show }

export default MediaController