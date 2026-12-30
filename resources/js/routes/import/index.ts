import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../wayfinder'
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
* @see \App\Http\Controllers\RecipeImportController::photos
 * @see app/Http/Controllers/RecipeImportController.php:29
 * @route '/import/photos'
 */
export const photos = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: photos.url(options),
    method: 'post',
})

photos.definition = {
    methods: ["post"],
    url: '/import/photos',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\RecipeImportController::photos
 * @see app/Http/Controllers/RecipeImportController.php:29
 * @route '/import/photos'
 */
photos.url = (options?: RouteQueryOptions) => {
    return photos.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\RecipeImportController::photos
 * @see app/Http/Controllers/RecipeImportController.php:29
 * @route '/import/photos'
 */
photos.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: photos.url(options),
    method: 'post',
})

    /**
* @see \App\Http\Controllers\RecipeImportController::photos
 * @see app/Http/Controllers/RecipeImportController.php:29
 * @route '/import/photos'
 */
    const photosForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
        action: photos.url(options),
        method: 'post',
    })

            /**
* @see \App\Http\Controllers\RecipeImportController::photos
 * @see app/Http/Controllers/RecipeImportController.php:29
 * @route '/import/photos'
 */
        photosForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
            action: photos.url(options),
            method: 'post',
        })
    
    photos.form = photosForm
/**
* @see \App\Http\Controllers\RecipeImportController::url
 * @see app/Http/Controllers/RecipeImportController.php:51
 * @route '/import/url'
 */
export const url = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: url.url(options),
    method: 'post',
})

url.definition = {
    methods: ["post"],
    url: '/import/url',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Http\Controllers\RecipeImportController::url
 * @see app/Http/Controllers/RecipeImportController.php:51
 * @route '/import/url'
 */
url.url = (options?: RouteQueryOptions) => {
    return url.definition.url + queryParams(options)
}

/**
* @see \App\Http\Controllers\RecipeImportController::url
 * @see app/Http/Controllers/RecipeImportController.php:51
 * @route '/import/url'
 */
url.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: url.url(options),
    method: 'post',
})

    /**
* @see \App\Http\Controllers\RecipeImportController::url
 * @see app/Http/Controllers/RecipeImportController.php:51
 * @route '/import/url'
 */
    const urlForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
        action: url.url(options),
        method: 'post',
    })

            /**
* @see \App\Http\Controllers\RecipeImportController::url
 * @see app/Http/Controllers/RecipeImportController.php:51
 * @route '/import/url'
 */
        urlForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
            action: url.url(options),
            method: 'post',
        })
    
    url.form = urlForm
const importMethod = {
    index: Object.assign(index, index),
photos: Object.assign(photos, photos),
url: Object.assign(url, url),
}

export default importMethod