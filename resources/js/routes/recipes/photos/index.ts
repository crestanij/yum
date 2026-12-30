import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../wayfinder'
/**
* @see \App\Http\Controllers\RecipeController::destroy
 * @see app/Http/Controllers/RecipeController.php:468
 * @route '/recipes/{recipe}/photos/{photo}'
 */
export const destroy = (args: { recipe: number | { id: number }, photo: number | { id: number } } | [recipe: number | { id: number }, photo: number | { id: number } ], options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroy.url(args, options),
    method: 'delete',
})

destroy.definition = {
    methods: ["delete"],
    url: '/recipes/{recipe}/photos/{photo}',
} satisfies RouteDefinition<["delete"]>

/**
* @see \App\Http\Controllers\RecipeController::destroy
 * @see app/Http/Controllers/RecipeController.php:468
 * @route '/recipes/{recipe}/photos/{photo}'
 */
destroy.url = (args: { recipe: number | { id: number }, photo: number | { id: number } } | [recipe: number | { id: number }, photo: number | { id: number } ], options?: RouteQueryOptions) => {
    if (Array.isArray(args)) {
        args = {
                    recipe: args[0],
                    photo: args[1],
                }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
                        recipe: typeof args.recipe === 'object'
                ? args.recipe.id
                : args.recipe,
                                photo: typeof args.photo === 'object'
                ? args.photo.id
                : args.photo,
                }

    return destroy.definition.url
            .replace('{recipe}', parsedArgs.recipe.toString())
            .replace('{photo}', parsedArgs.photo.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Http\Controllers\RecipeController::destroy
 * @see app/Http/Controllers/RecipeController.php:468
 * @route '/recipes/{recipe}/photos/{photo}'
 */
destroy.delete = (args: { recipe: number | { id: number }, photo: number | { id: number } } | [recipe: number | { id: number }, photo: number | { id: number } ], options?: RouteQueryOptions): RouteDefinition<'delete'> => ({
    url: destroy.url(args, options),
    method: 'delete',
})

    /**
* @see \App\Http\Controllers\RecipeController::destroy
 * @see app/Http/Controllers/RecipeController.php:468
 * @route '/recipes/{recipe}/photos/{photo}'
 */
    const destroyForm = (args: { recipe: number | { id: number }, photo: number | { id: number } } | [recipe: number | { id: number }, photo: number | { id: number } ], options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
        action: destroy.url(args, {
                    [options?.mergeQuery ? 'mergeQuery' : 'query']: {
                        _method: 'DELETE',
                        ...(options?.query ?? options?.mergeQuery ?? {}),
                    }
                }),
        method: 'post',
    })

            /**
* @see \App\Http\Controllers\RecipeController::destroy
 * @see app/Http/Controllers/RecipeController.php:468
 * @route '/recipes/{recipe}/photos/{photo}'
 */
        destroyForm.delete = (args: { recipe: number | { id: number }, photo: number | { id: number } } | [recipe: number | { id: number }, photo: number | { id: number } ], options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
            action: destroy.url(args, {
                        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
                            _method: 'DELETE',
                            ...(options?.query ?? options?.mergeQuery ?? {}),
                        }
                    }),
            method: 'post',
        })
    
    destroy.form = destroyForm
const photos = {
    destroy: Object.assign(destroy, destroy),
}

export default photos