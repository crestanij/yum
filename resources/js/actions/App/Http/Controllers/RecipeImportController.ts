import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../wayfinder'
/**
* @see \App\Http\Controllers\RecipeImportController::index
 * @see app/Http/Controllers/RecipeImportController.php:22
 * @route '/import'
 */
export const index = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

index.definition = {
    methods: ["get","head"],
    url: '/import',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Http\Controllers\RecipeImportController::index
 * @see app/Http/Controllers/RecipeImportController.php:22
 * @route '/import'
 */
index.url = (options?: RouteQueryOptions) => {
    return index.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\RecipeImportController::index
 * @see app/Http/Controllers/RecipeImportController.php:22
 * @route '/import'
 */
index.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})
/**
* @see \App\Http\Controllers\RecipeImportController::index
 * @see app/Http/Controllers/RecipeImportController.php:22
 * @route '/import'
 */
index.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: index.url(options),
    method: 'head',
})

    /**
* @see \App\Http\Controllers\RecipeImportController::index
 * @see app/Http/Controllers/RecipeImportController.php:22
 * @route '/import'
 */
    const indexForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
        action: index.url(options),
        method: 'get',
    })

            /**
* @see \App\Http\Controllers\RecipeImportController::index
 * @see app/Http/Controllers/RecipeImportController.php:22
 * @route '/import'
 */
        indexForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
            action: index.url(options),
            method: 'get',
        })
            /**
* @see \App\Http\Controllers\RecipeImportController::index
 * @see app/Http/Controllers/RecipeImportController.php:22
 * @route '/import'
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
* @see \App\Http\Controllers\RecipeImportController::fromPhotos
 * @see app/Http/Controllers/RecipeImportController.php:29
 * @route '/import/photos'
 */
export const fromPhotos = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: fromPhotos.url(options),
    method: 'post',
})

fromPhotos.definition = {
    methods: ["post"],
    url: '/import/photos',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\RecipeImportController::fromPhotos
 * @see app/Http/Controllers/RecipeImportController.php:29
 * @route '/import/photos'
 */
fromPhotos.url = (options?: RouteQueryOptions) => {
    return fromPhotos.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\RecipeImportController::fromPhotos
 * @see app/Http/Controllers/RecipeImportController.php:29
 * @route '/import/photos'
 */
fromPhotos.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: fromPhotos.url(options),
    method: 'post',
})

    /**
* @see \App\Http\Controllers\RecipeImportController::fromPhotos
 * @see app/Http/Controllers/RecipeImportController.php:29
 * @route '/import/photos'
 */
    const fromPhotosForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
        action: fromPhotos.url(options),
        method: 'post',
    })

            /**
* @see \App\Http\Controllers\RecipeImportController::fromPhotos
 * @see app/Http/Controllers/RecipeImportController.php:29
 * @route '/import/photos'
 */
        fromPhotosForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
            action: fromPhotos.url(options),
            method: 'post',
        })
    
    fromPhotos.form = fromPhotosForm
/**
* @see \App\Http\Controllers\RecipeImportController::fromUrl
 * @see app/Http/Controllers/RecipeImportController.php:51
 * @route '/import/url'
 */
export const fromUrl = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: fromUrl.url(options),
    method: 'post',
})

fromUrl.definition = {
    methods: ["post"],
    url: '/import/url',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\RecipeImportController::fromUrl
 * @see app/Http/Controllers/RecipeImportController.php:51
 * @route '/import/url'
 */
fromUrl.url = (options?: RouteQueryOptions) => {
    return fromUrl.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\RecipeImportController::fromUrl
 * @see app/Http/Controllers/RecipeImportController.php:51
 * @route '/import/url'
 */
fromUrl.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: fromUrl.url(options),
    method: 'post',
})

    /**
* @see \App\Http\Controllers\RecipeImportController::fromUrl
 * @see app/Http/Controllers/RecipeImportController.php:51
 * @route '/import/url'
 */
    const fromUrlForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
        action: fromUrl.url(options),
        method: 'post',
    })

            /**
* @see \App\Http\Controllers\RecipeImportController::fromUrl
 * @see app/Http/Controllers/RecipeImportController.php:51
 * @route '/import/url'
 */
        fromUrlForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
            action: fromUrl.url(options),
            method: 'post',
        })
    
    fromUrl.form = fromUrlForm
const RecipeImportController = { index, fromPhotos, fromUrl }

export default RecipeImportController