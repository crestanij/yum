import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../wayfinder'
/**
* @see \App\Http\Controllers\RecipeLogController::store
 * @see app/Http/Controllers/RecipeLogController.php:17
 * @route '/recipes/{recipe}/logs'
 */
export const store = (args: { recipe: number | { id: number } } | [recipe: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(args, options),
    method: 'post',
})

store.definition = {
    methods: ["post"],
    url: '/recipes/{recipe}/logs',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\RecipeLogController::store
 * @see app/Http/Controllers/RecipeLogController.php:17
 * @route '/recipes/{recipe}/logs'
 */
store.url = (args: { recipe: number | { id: number } } | [recipe: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { recipe: args }
    }

            if (typeof args === 'object' && !Array.isArray(args) && 'id' in args) {
            args = { recipe: args.id }
        }
    
    if (Array.isArray(args)) {
        args = {
                    recipe: args[0],
                }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
                        recipe: typeof args.recipe === 'object'
                ? args.recipe.id
                : args.recipe,
                }

    return store.definition.url
            .replace('{recipe}', parsedArgs.recipe.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\RecipeLogController::store
 * @see app/Http/Controllers/RecipeLogController.php:17
 * @route '/recipes/{recipe}/logs'
 */
store.post = (args: { recipe: number | { id: number } } | [recipe: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: store.url(args, options),
    method: 'post',
})

    /**
* @see \App\Http\Controllers\RecipeLogController::store
 * @see app/Http/Controllers/RecipeLogController.php:17
 * @route '/recipes/{recipe}/logs'
 */
    const storeForm = (args: { recipe: number | { id: number } } | [recipe: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
        action: store.url(args, options),
        method: 'post',
    })

            /**
* @see \App\Http\Controllers\RecipeLogController::store
 * @see app/Http/Controllers/RecipeLogController.php:17
 * @route '/recipes/{recipe}/logs'
 */
        storeForm.post = (args: { recipe: number | { id: number } } | [recipe: number | { id: number } ] | number | { id: number }, options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
            action: store.url(args, options),
            method: 'post',
        })
    
    store.form = storeForm
/**
* @see \App\Http\Controllers\RecipeLogController::destroy
 * @see app/Http/Controllers/RecipeLogController.php:50
 * @route '/recipes/{recipe}/logs/{log}'
 */
export const destroy = (args: { recipe: number | { id: number }, log: number | { id: number } } | [recipe: number | { id: number }, log: number | { id: number } ], options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroy.url(args, options),
    method: 'delete',
})

destroy.definition = {
    methods: ["delete"],
    url: '/recipes/{recipe}/logs/{log}',
} satisfies RouteDefinition<["delete"]>

/**
* @see \App\Http\Controllers\RecipeLogController::destroy
 * @see app/Http/Controllers/RecipeLogController.php:50
 * @route '/recipes/{recipe}/logs/{log}'
 */
destroy.url = (args: { recipe: number | { id: number }, log: number | { id: number } } | [recipe: number | { id: number }, log: number | { id: number } ], options?: RouteQueryOptions) => {
    if (Array.isArray(args)) {
        args = {
                    recipe: args[0],
                    log: args[1],
                }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
                        recipe: typeof args.recipe === 'object'
                ? args.recipe.id
                : args.recipe,
                                log: typeof args.log === 'object'
                ? args.log.id
                : args.log,
                }

    return destroy.definition.url
            .replace('{recipe}', parsedArgs.recipe.toString())
            .replace('{log}', parsedArgs.log.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\RecipeLogController::destroy
 * @see app/Http/Controllers/RecipeLogController.php:50
 * @route '/recipes/{recipe}/logs/{log}'
 */
destroy.delete = (args: { recipe: number | { id: number }, log: number | { id: number } } | [recipe: number | { id: number }, log: number | { id: number } ], options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroy.url(args, options),
    method: 'delete',
})

    /**
* @see \App\Http\Controllers\RecipeLogController::destroy
 * @see app/Http/Controllers/RecipeLogController.php:50
 * @route '/recipes/{recipe}/logs/{log}'
 */
    const destroyForm = (args: { recipe: number | { id: number }, log: number | { id: number } } | [recipe: number | { id: number }, log: number | { id: number } ], options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
        action: destroy.url(args, {
                    [options?.mergeQuery ? 'mergeQuery' : 'query']: {
                        _method: 'DELETE',
                        ...(options?.query ?? options?.mergeQuery ?? {}),
                    }
                }),
        method: 'post',
    })

            /**
* @see \App\Http\Controllers\RecipeLogController::destroy
 * @see app/Http/Controllers/RecipeLogController.php:50
 * @route '/recipes/{recipe}/logs/{log}'
 */
        destroyForm.delete = (args: { recipe: number | { id: number }, log: number | { id: number } } | [recipe: number | { id: number }, log: number | { id: number } ], options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
            action: destroy.url(args, {
                        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
                            _method: 'DELETE',
                            ...(options?.query ?? options?.mergeQuery ?? {}),
                        }
                    }),
            method: 'post',
        })
    
    destroy.form = destroyForm
const logs = {
    store: Object.assign(store, store),
destroy: Object.assign(destroy, destroy),
}

export default logs