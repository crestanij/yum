import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../wayfinder'
/**
* @see \App\Http\Controllers\SharedRecipeController::recipe
 * @see app/Http/Controllers/SharedRecipeController.php:11
 * @route '/s/{token}'
 */
export const recipe = (args: { token: string | number } | [token: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: recipe.url(args, options),
    method: 'get',
})

recipe.definition = {
    methods: ["get","head"],
    url: '/s/{token}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\SharedRecipeController::recipe
 * @see app/Http/Controllers/SharedRecipeController.php:11
 * @route '/s/{token}'
 */
recipe.url = (args: { token: string | number } | [token: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { token: args }
    }

    
    if (Array.isArray(args)) {
        args = {
                    token: args[0],
                }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
                        token: args.token,
                }

    return recipe.definition.url
            .replace('{token}', parsedArgs.token.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\SharedRecipeController::recipe
 * @see app/Http/Controllers/SharedRecipeController.php:11
 * @route '/s/{token}'
 */
recipe.get = (args: { token: string | number } | [token: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: recipe.url(args, options),
    method: 'get',
})
/**
* @see \App\Http\Controllers\SharedRecipeController::recipe
 * @see app/Http/Controllers/SharedRecipeController.php:11
 * @route '/s/{token}'
 */
recipe.head = (args: { token: string | number } | [token: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: recipe.url(args, options),
    method: 'head',
})

    /**
* @see \App\Http\Controllers\SharedRecipeController::recipe
 * @see app/Http/Controllers/SharedRecipeController.php:11
 * @route '/s/{token}'
 */
    const recipeForm = (args: { token: string | number } | [token: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
        action: recipe.url(args, options),
        method: 'get',
    })

            /**
* @see \App\Http\Controllers\SharedRecipeController::recipe
 * @see app/Http/Controllers/SharedRecipeController.php:11
 * @route '/s/{token}'
 */
        recipeForm.get = (args: { token: string | number } | [token: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
            action: recipe.url(args, options),
            method: 'get',
        })
            /**
* @see \App\Http\Controllers\SharedRecipeController::recipe
 * @see app/Http/Controllers/SharedRecipeController.php:11
 * @route '/s/{token}'
 */
        recipeForm.head = (args: { token: string | number } | [token: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
            action: recipe.url(args, {
                        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
                            _method: 'HEAD',
                            ...(options?.query ?? options?.mergeQuery ?? {}),
                        }
                    }),
            method: 'get',
        })
    
    recipe.form = recipeForm
/**
* @see \App\Http\Controllers\MediaController::media
 * @see app/Http/Controllers/MediaController.php:27
 * @route '/s/{token}/media/{path}'
 */
export const media = (args: { token: string | number, path: string | number } | [token: string | number, path: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: media.url(args, options),
    method: 'get',
})

media.definition = {
    methods: ["get","head"],
    url: '/s/{token}/media/{path}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\MediaController::media
 * @see app/Http/Controllers/MediaController.php:27
 * @route '/s/{token}/media/{path}'
 */
media.url = (args: { token: string | number, path: string | number } | [token: string | number, path: string | number ], options?: RouteQueryOptions) => {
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

    return media.definition.url
            .replace('{token}', parsedArgs.token.toString())
            .replace('{path}', parsedArgs.path.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\MediaController::media
 * @see app/Http/Controllers/MediaController.php:27
 * @route '/s/{token}/media/{path}'
 */
media.get = (args: { token: string | number, path: string | number } | [token: string | number, path: string | number ], options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: media.url(args, options),
    method: 'get',
})
/**
* @see \App\Http\Controllers\MediaController::media
 * @see app/Http/Controllers/MediaController.php:27
 * @route '/s/{token}/media/{path}'
 */
media.head = (args: { token: string | number, path: string | number } | [token: string | number, path: string | number ], options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: media.url(args, options),
    method: 'head',
})

    /**
* @see \App\Http\Controllers\MediaController::media
 * @see app/Http/Controllers/MediaController.php:27
 * @route '/s/{token}/media/{path}'
 */
    const mediaForm = (args: { token: string | number, path: string | number } | [token: string | number, path: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
        action: media.url(args, options),
        method: 'get',
    })

            /**
* @see \App\Http\Controllers\MediaController::media
 * @see app/Http/Controllers/MediaController.php:27
 * @route '/s/{token}/media/{path}'
 */
        mediaForm.get = (args: { token: string | number, path: string | number } | [token: string | number, path: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
            action: media.url(args, options),
            method: 'get',
        })
            /**
* @see \App\Http\Controllers\MediaController::media
 * @see app/Http/Controllers/MediaController.php:27
 * @route '/s/{token}/media/{path}'
 */
        mediaForm.head = (args: { token: string | number, path: string | number } | [token: string | number, path: string | number ], options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
            action: media.url(args, {
                        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
                            _method: 'HEAD',
                            ...(options?.query ?? options?.mergeQuery ?? {}),
                        }
                    }),
            method: 'get',
        })
    
    media.form = mediaForm
const shared = {
    recipe: Object.assign(recipe, recipe),
media: Object.assign(media, media),
}

export default shared