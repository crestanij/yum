import { queryParams, type RouteQueryOptions, type RouteDefinition, type RouteFormDefinition, applyUrlDefaults } from './../../../../../../wayfinder'
/**
* @see \App\Core\Http\Controllers\Admin\BackupController::index
 * @see app/Core/Http/Controllers/Admin/BackupController.php:22
 * @route '/admin/backups'
 */
export const index = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})

index.definition = {
    methods: ["get","head"],
    url: '/admin/backups',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Core\Http\Controllers\Admin\BackupController::index
 * @see app/Core/Http/Controllers/Admin/BackupController.php:22
 * @route '/admin/backups'
 */
index.url = (options?: RouteQueryOptions) => {
    return index.definition.url + queryParams(options)
}

/**
* @see \App\Core\Http\Controllers\Admin\BackupController::index
 * @see app/Core/Http/Controllers/Admin/BackupController.php:22
 * @route '/admin/backups'
 */
index.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: index.url(options),
    method: 'get',
})
/**
* @see \App\Core\Http\Controllers\Admin\BackupController::index
 * @see app/Core/Http/Controllers/Admin/BackupController.php:22
 * @route '/admin/backups'
 */
index.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: index.url(options),
    method: 'head',
})

    /**
* @see \App\Core\Http\Controllers\Admin\BackupController::index
 * @see app/Core/Http/Controllers/Admin/BackupController.php:22
 * @route '/admin/backups'
 */
    const indexForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
        action: index.url(options),
        method: 'get',
    })

            /**
* @see \App\Core\Http\Controllers\Admin\BackupController::index
 * @see app/Core/Http/Controllers/Admin/BackupController.php:22
 * @route '/admin/backups'
 */
        indexForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
            action: index.url(options),
            method: 'get',
        })
            /**
* @see \App\Core\Http\Controllers\Admin\BackupController::index
 * @see app/Core/Http/Controllers/Admin/BackupController.php:22
 * @route '/admin/backups'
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
* @see \App\Core\Http\Controllers\Admin\BackupController::createSnapshot
 * @see app/Core/Http/Controllers/Admin/BackupController.php:45
 * @route '/admin/backups'
 */
export const createSnapshot = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: createSnapshot.url(options),
    method: 'post',
})

createSnapshot.definition = {
    methods: ["post"],
    url: '/admin/backups',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Core\Http\Controllers\Admin\BackupController::createSnapshot
 * @see app/Core/Http/Controllers/Admin/BackupController.php:45
 * @route '/admin/backups'
 */
createSnapshot.url = (options?: RouteQueryOptions) => {
    return createSnapshot.definition.url + queryParams(options)
}

/**
* @see \App\Core\Http\Controllers\Admin\BackupController::createSnapshot
 * @see app/Core/Http/Controllers/Admin/BackupController.php:45
 * @route '/admin/backups'
 */
createSnapshot.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: createSnapshot.url(options),
    method: 'post',
})

    /**
* @see \App\Core\Http\Controllers\Admin\BackupController::createSnapshot
 * @see app/Core/Http/Controllers/Admin/BackupController.php:45
 * @route '/admin/backups'
 */
    const createSnapshotForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
        action: createSnapshot.url(options),
        method: 'post',
    })

            /**
* @see \App\Core\Http\Controllers\Admin\BackupController::createSnapshot
 * @see app/Core/Http/Controllers/Admin/BackupController.php:45
 * @route '/admin/backups'
 */
        createSnapshotForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
            action: createSnapshot.url(options),
            method: 'post',
        })
    
    createSnapshot.form = createSnapshotForm
/**
* @see \App\Core\Http\Controllers\Admin\BackupController::downloadFreshZip
 * @see app/Core/Http/Controllers/Admin/BackupController.php:66
 * @route '/admin/backups/download-fresh'
 */
export const downloadFreshZip = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: downloadFreshZip.url(options),
    method: 'get',
})

downloadFreshZip.definition = {
    methods: ["get","head"],
    url: '/admin/backups/download-fresh',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Core\Http\Controllers\Admin\BackupController::downloadFreshZip
 * @see app/Core/Http/Controllers/Admin/BackupController.php:66
 * @route '/admin/backups/download-fresh'
 */
downloadFreshZip.url = (options?: RouteQueryOptions) => {
    return downloadFreshZip.definition.url + queryParams(options)
}

/**
* @see \App\Core\Http\Controllers\Admin\BackupController::downloadFreshZip
 * @see app/Core/Http/Controllers/Admin/BackupController.php:66
 * @route '/admin/backups/download-fresh'
 */
downloadFreshZip.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: downloadFreshZip.url(options),
    method: 'get',
})
/**
* @see \App\Core\Http\Controllers\Admin\BackupController::downloadFreshZip
 * @see app/Core/Http/Controllers/Admin/BackupController.php:66
 * @route '/admin/backups/download-fresh'
 */
downloadFreshZip.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: downloadFreshZip.url(options),
    method: 'head',
})

    /**
* @see \App\Core\Http\Controllers\Admin\BackupController::downloadFreshZip
 * @see app/Core/Http/Controllers/Admin/BackupController.php:66
 * @route '/admin/backups/download-fresh'
 */
    const downloadFreshZipForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
        action: downloadFreshZip.url(options),
        method: 'get',
    })

            /**
* @see \App\Core\Http\Controllers\Admin\BackupController::downloadFreshZip
 * @see app/Core/Http/Controllers/Admin/BackupController.php:66
 * @route '/admin/backups/download-fresh'
 */
        downloadFreshZipForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
            action: downloadFreshZip.url(options),
            method: 'get',
        })
            /**
* @see \App\Core\Http\Controllers\Admin\BackupController::downloadFreshZip
 * @see app/Core/Http/Controllers/Admin/BackupController.php:66
 * @route '/admin/backups/download-fresh'
 */
        downloadFreshZipForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
            action: downloadFreshZip.url({
                        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
                            _method: 'HEAD',
                            ...(options?.query ?? options?.mergeQuery ?? {}),
                        }
                    }),
            method: 'get',
        })
    
    downloadFreshZip.form = downloadFreshZipForm
/**
* @see \App\Core\Http\Controllers\Admin\BackupController::downloadZip
 * @see app/Core/Http/Controllers/Admin/BackupController.php:56
 * @route '/admin/backups/download/{filename}'
 */
export const downloadZip = (args: { filename: string | number } | [filename: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: downloadZip.url(args, options),
    method: 'get',
})

downloadZip.definition = {
    methods: ["get","head"],
    url: '/admin/backups/download/{filename}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Core\Http\Controllers\Admin\BackupController::downloadZip
 * @see app/Core/Http/Controllers/Admin/BackupController.php:56
 * @route '/admin/backups/download/{filename}'
 */
downloadZip.url = (args: { filename: string | number } | [filename: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { filename: args }
    }

    
    if (Array.isArray(args)) {
        args = {
                    filename: args[0],
                }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
                        filename: args.filename,
                }

    return downloadZip.definition.url
            .replace('{filename}', parsedArgs.filename.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Core\Http\Controllers\Admin\BackupController::downloadZip
 * @see app/Core/Http/Controllers/Admin/BackupController.php:56
 * @route '/admin/backups/download/{filename}'
 */
downloadZip.get = (args: { filename: string | number } | [filename: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: downloadZip.url(args, options),
    method: 'get',
})
/**
* @see \App\Core\Http\Controllers\Admin\BackupController::downloadZip
 * @see app/Core/Http/Controllers/Admin/BackupController.php:56
 * @route '/admin/backups/download/{filename}'
 */
downloadZip.head = (args: { filename: string | number } | [filename: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: downloadZip.url(args, options),
    method: 'head',
})

    /**
* @see \App\Core\Http\Controllers\Admin\BackupController::downloadZip
 * @see app/Core/Http/Controllers/Admin/BackupController.php:56
 * @route '/admin/backups/download/{filename}'
 */
    const downloadZipForm = (args: { filename: string | number } | [filename: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
        action: downloadZip.url(args, options),
        method: 'get',
    })

            /**
* @see \App\Core\Http\Controllers\Admin\BackupController::downloadZip
 * @see app/Core/Http/Controllers/Admin/BackupController.php:56
 * @route '/admin/backups/download/{filename}'
 */
        downloadZipForm.get = (args: { filename: string | number } | [filename: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
            action: downloadZip.url(args, options),
            method: 'get',
        })
            /**
* @see \App\Core\Http\Controllers\Admin\BackupController::downloadZip
 * @see app/Core/Http/Controllers/Admin/BackupController.php:56
 * @route '/admin/backups/download/{filename}'
 */
        downloadZipForm.head = (args: { filename: string | number } | [filename: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
            action: downloadZip.url(args, {
                        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
                            _method: 'HEAD',
                            ...(options?.query ?? options?.mergeQuery ?? {}),
                        }
                    }),
            method: 'get',
        })
    
    downloadZip.form = downloadZipForm
/**
* @see \App\Core\Http\Controllers\Admin\BackupController::exportJson
 * @see app/Core/Http/Controllers/Admin/BackupController.php:75
 * @route '/admin/backups/export-json'
 */
export const exportJson = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: exportJson.url(options),
    method: 'get',
})

exportJson.definition = {
    methods: ["get","head"],
    url: '/admin/backups/export-json',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Core\Http\Controllers\Admin\BackupController::exportJson
 * @see app/Core/Http/Controllers/Admin/BackupController.php:75
 * @route '/admin/backups/export-json'
 */
exportJson.url = (options?: RouteQueryOptions) => {
    return exportJson.definition.url + queryParams(options)
}

/**
* @see \App\Core\Http\Controllers\Admin\BackupController::exportJson
 * @see app/Core/Http/Controllers/Admin/BackupController.php:75
 * @route '/admin/backups/export-json'
 */
exportJson.get = (options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: exportJson.url(options),
    method: 'get',
})
/**
* @see \App\Core\Http\Controllers\Admin\BackupController::exportJson
 * @see app/Core/Http/Controllers/Admin/BackupController.php:75
 * @route '/admin/backups/export-json'
 */
exportJson.head = (options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: exportJson.url(options),
    method: 'head',
})

    /**
* @see \App\Core\Http\Controllers\Admin\BackupController::exportJson
 * @see app/Core/Http/Controllers/Admin/BackupController.php:75
 * @route '/admin/backups/export-json'
 */
    const exportJsonForm = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
        action: exportJson.url(options),
        method: 'get',
    })

            /**
* @see \App\Core\Http\Controllers\Admin\BackupController::exportJson
 * @see app/Core/Http/Controllers/Admin/BackupController.php:75
 * @route '/admin/backups/export-json'
 */
        exportJsonForm.get = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
            action: exportJson.url(options),
            method: 'get',
        })
            /**
* @see \App\Core\Http\Controllers\Admin\BackupController::exportJson
 * @see app/Core/Http/Controllers/Admin/BackupController.php:75
 * @route '/admin/backups/export-json'
 */
        exportJsonForm.head = (options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
            action: exportJson.url({
                        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
                            _method: 'HEAD',
                            ...(options?.query ?? options?.mergeQuery ?? {}),
                        }
                    }),
            method: 'get',
        })
    
    exportJson.form = exportJsonForm
/**
* @see \App\Core\Http\Controllers\Admin\BackupController::exportCustom
 * @see app/Core/Http/Controllers/Admin/BackupController.php:87
 * @route '/admin/backups/export/{exporterKey}'
 */
export const exportCustom = (args: { exporterKey: string | number } | [exporterKey: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: exportCustom.url(args, options),
    method: 'get',
})

exportCustom.definition = {
    methods: ["get","head"],
    url: '/admin/backups/export/{exporterKey}',
} satisfies RouteDefinition<["get","head"]>

/**
* @see \App\Core\Http\Controllers\Admin\BackupController::exportCustom
 * @see app/Core/Http/Controllers/Admin/BackupController.php:87
 * @route '/admin/backups/export/{exporterKey}'
 */
exportCustom.url = (args: { exporterKey: string | number } | [exporterKey: string | number ] | string | number, options?: RouteQueryOptions) => {
    if (typeof args === 'string' || typeof args === 'number') {
        args = { exporterKey: args }
    }

    
    if (Array.isArray(args)) {
        args = {
                    exporterKey: args[0],
                }
    }

    args = applyUrlDefaults(args)

    const parsedArgs = {
                        exporterKey: args.exporterKey,
                }

    return exportCustom.definition.url
            .replace('{exporterKey}', parsedArgs.exporterKey.toString())
            .replace(/\/+$/, '') + queryParams(options)
}

/**
* @see \App\Core\Http\Controllers\Admin\BackupController::exportCustom
 * @see app/Core/Http/Controllers/Admin/BackupController.php:87
 * @route '/admin/backups/export/{exporterKey}'
 */
exportCustom.get = (args: { exporterKey: string | number } | [exporterKey: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'get'> => ({
    url: exportCustom.url(args, options),
    method: 'get',
})
/**
* @see \App\Core\Http\Controllers\Admin\BackupController::exportCustom
 * @see app/Core/Http/Controllers/Admin/BackupController.php:87
 * @route '/admin/backups/export/{exporterKey}'
 */
exportCustom.head = (args: { exporterKey: string | number } | [exporterKey: string | number ] | string | number, options?: RouteQueryOptions): RouteDefinition<'head'> => ({
    url: exportCustom.url(args, options),
    method: 'head',
})

    /**
* @see \App\Core\Http\Controllers\Admin\BackupController::exportCustom
 * @see app/Core/Http/Controllers/Admin/BackupController.php:87
 * @route '/admin/backups/export/{exporterKey}'
 */
    const exportCustomForm = (args: { exporterKey: string | number } | [exporterKey: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
        action: exportCustom.url(args, options),
        method: 'get',
    })

            /**
* @see \App\Core\Http\Controllers\Admin\BackupController::exportCustom
 * @see app/Core/Http/Controllers/Admin/BackupController.php:87
 * @route '/admin/backups/export/{exporterKey}'
 */
        exportCustomForm.get = (args: { exporterKey: string | number } | [exporterKey: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
            action: exportCustom.url(args, options),
            method: 'get',
        })
            /**
* @see \App\Core\Http\Controllers\Admin\BackupController::exportCustom
 * @see app/Core/Http/Controllers/Admin/BackupController.php:87
 * @route '/admin/backups/export/{exporterKey}'
 */
        exportCustomForm.head = (args: { exporterKey: string | number } | [exporterKey: string | number ] | string | number, options?: RouteQueryOptions): RouteFormDefinition<'get'> => ({
            action: exportCustom.url(args, {
                        [options?.mergeQuery ? 'mergeQuery' : 'query']: {
                            _method: 'HEAD',
                            ...(options?.query ?? options?.mergeQuery ?? {}),
                        }
                    }),
            method: 'get',
        })
    
    exportCustom.form = exportCustomForm
/**
* @see \App\Core\Http\Controllers\Admin\BackupController::restore
 * @see app/Core/Http/Controllers/Admin/BackupController.php:98
 * @route '/admin/backups/restore'
 */
export const restore = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: restore.url(options),
    method: 'post',
})

restore.definition = {
    methods: ["post"],
    url: '/admin/backups/restore',
} satisfies RouteDefinition<["post"]>

/**
* @see \App\Core\Http\Controllers\Admin\BackupController::restore
 * @see app/Core/Http/Controllers/Admin/BackupController.php:98
 * @route '/admin/backups/restore'
 */
restore.url = (options?: RouteQueryOptions) => {
    return restore.definition.url + queryParams(options)
}

/**
* @see \App\Core\Http\Controllers\Admin\BackupController::restore
 * @see app/Core/Http/Controllers/Admin/BackupController.php:98
 * @route '/admin/backups/restore'
 */
restore.post = (options?: RouteQueryOptions): RouteDefinition<'post'> => ({
    url: restore.url(options),
    method: 'post',
})

    /**
* @see \App\Core\Http\Controllers\Admin\BackupController::restore
 * @see app/Core/Http/Controllers/Admin/BackupController.php:98
 * @route '/admin/backups/restore'
 */
    const restoreForm = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
        action: restore.url(options),
        method: 'post',
    })

            /**
* @see \App\Core\Http\Controllers\Admin\BackupController::restore
 * @see app/Core/Http/Controllers/Admin/BackupController.php:98
 * @route '/admin/backups/restore'
 */
        restoreForm.post = (options?: RouteQueryOptions): RouteFormDefinition<'post'> => ({
            action: restore.url(options),
            method: 'post',
        })
    
    restore.form = restoreForm
const BackupController = { index, createSnapshot, downloadFreshZip, downloadZip, exportJson, exportCustom, restore }

export default BackupController