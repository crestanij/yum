import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition } from './../../../../../../wayfinder'
/**
* @see \App\Core\Http\Controllers\Settings\ProfileController::edit
 * @see app/Core/Http/Controllers/Settings/ProfileController.php:17
 * @route '/settings/profile'
 */
export const edit = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: edit.url(options),
    method: 'get',
})

edit.definition = {
    methods: ["get","head"],
    url: '/settings/profile',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Core\Http\Controllers\Settings\ProfileController::edit
 * @see app/Core/Http/Controllers/Settings/ProfileController.php:17
 * @route '/settings/profile'
 */
edit.url = (options?: RouteQueryOptions) => {
    return edit.definition.url + queryParams(options)
}

/**
* @see \App\Core\Http\Controllers\Settings\ProfileController::edit
 * @see app/Core/Http/Controllers/Settings/ProfileController.php:17
 * @route '/settings/profile'
 */
edit.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: edit.url(options),
    method: 'get',
})
/**
* @see \App\Core\Http\Controllers\Settings\ProfileController::edit
 * @see app/Core/Http/Controllers/Settings/ProfileController.php:17
 * @route '/settings/profile'
 */
edit.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: edit.url(options),
    method: 'head',
})

    /**
* @see \App\Core\Http\Controllers\Settings\ProfileController::edit
 * @see app/Core/Http/Controllers/Settings/ProfileController.php:17
 * @route '/settings/profile'
 */
    const editForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
        action: edit.url(options),
        method: 'get',
    })

            /**
* @see \App\Core\Http\Controllers\Settings\ProfileController::edit
 * @see app/Core/Http/Controllers/Settings/ProfileController.php:17
 * @route '/settings/profile'
 */
        editForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
            action: edit.url(options),
            method: 'get',
        })
            /**
* @see \App\Core\Http\Controllers\Settings\ProfileController::edit
 * @see app/Core/Http/Controllers/Settings/ProfileController.php:17
 * @route '/settings/profile'
 */
        editForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
            action: edit.url({
                        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
                            _method: 'HEAD',
                            ...(options?.query ?? options?.mergeQuery ?? {}),
                        }
                    }),
            method: 'get',
        })
    
    edit.form = editForm
/**
* @see \App\Core\Http\Controllers\Settings\ProfileController::update
 * @see app/Core/Http/Controllers/Settings/ProfileController.php:32
 * @route '/settings/profile'
 */
export const update = (options?: RouteQueryOptions): RouteDefinition<'patch'> => ({
    url: update.url(options),
    method: 'patch',
})

update.definition = {
    methods: ["patch"],
    url: '/settings/profile',
} satisfies RouteDefinition<["patch"]>

/**
* @see \App\Core\Http\Controllers\Settings\ProfileController::update
 * @see app/Core/Http/Controllers/Settings/ProfileController.php:32
 * @route '/settings/profile'
 */
update.url = (options?: RouteQueryOptions) => {
    return update.definition.url + queryParams(options)
}

/**
* @see \App\Core\Http\Controllers\Settings\ProfileController::update
 * @see app/Core/Http/Controllers/Settings/ProfileController.php:32
 * @route '/settings/profile'
 */
update.patch = (options?: RouteQueryOptions): RouteDefinition<'patch'> => ({
    url: update.url(options),
    method: 'patch',
})

    /**
* @see \App\Core\Http\Controllers\Settings\ProfileController::update
 * @see app/Core/Http/Controllers/Settings/ProfileController.php:32
 * @route '/settings/profile'
 */
    const updateForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
        action: update.url({
                    [options?.mergeQuery ? 'mergeQuery' : 'query']: {
                        _method: 'PATCH',
                        ...(options?.query ?? options?.mergeQuery ?? {}),
                    }
                }),
        method: 'post',
    })

            /**
* @see \App\Core\Http\Controllers\Settings\ProfileController::update
 * @see app/Core/Http/Controllers/Settings/ProfileController.php:32
 * @route '/settings/profile'
 */
        updateForm.patch = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
            action: update.url({
                        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
                            _method: 'PATCH',
                            ...(options?.query ?? options?.mergeQuery ?? {}),
                        }
                    }),
            method: 'post',
        })
    
    update.form = updateForm
/**
* @see \App\Core\Http\Controllers\Settings\ProfileController::updatePassword
 * @see app/Core/Http/Controllers/Settings/ProfileController.php:52
 * @route '/settings/password'
 */
export const updatePassword = (options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: updatePassword.url(options),
    method: 'put',
})

updatePassword.definition = {
    methods: ["put"],
    url: '/settings/password',
} satisfies RouteDefinition<["put"]>

/**
* @see \App\Core\Http\Controllers\Settings\ProfileController::updatePassword
 * @see app/Core/Http/Controllers/Settings/ProfileController.php:52
 * @route '/settings/password'
 */
updatePassword.url = (options?: RouteQueryOptions) => {
    return updatePassword.definition.url + queryParams(options)
}

/**
* @see \App\Core\Http\Controllers\Settings\ProfileController::updatePassword
 * @see app/Core/Http/Controllers/Settings/ProfileController.php:52
 * @route '/settings/password'
 */
updatePassword.put = (options?: RouteQueryOptions): RouteDefinition<'put'> => ({
    url: updatePassword.url(options),
    method: 'put',
})

    /**
* @see \App\Core\Http\Controllers\Settings\ProfileController::updatePassword
 * @see app/Core/Http/Controllers/Settings/ProfileController.php:52
 * @route '/settings/password'
 */
    const updatePasswordForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
        action: updatePassword.url({
                    [options?.mergeQuery ? 'mergeQuery' : 'query']: {
                        _method: 'PUT',
                        ...(options?.query ?? options?.mergeQuery ?? {}),
                    }
                }),
        method: 'post',
    })

            /**
* @see \App\Core\Http\Controllers\Settings\ProfileController::updatePassword
 * @see app/Core/Http/Controllers/Settings/ProfileController.php:52
 * @route '/settings/password'
 */
        updatePasswordForm.put = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
            action: updatePassword.url({
                        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
                            _method: 'PUT',
                            ...(options?.query ?? options?.mergeQuery ?? {}),
                        }
                    }),
            method: 'post',
        })
    
    updatePassword.form = updatePasswordForm
const ProfileController = { edit, update, updatePassword }

export default ProfileController