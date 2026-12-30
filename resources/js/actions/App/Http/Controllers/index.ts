import SharedRecipeController from './SharedRecipeController'
import MediaController from './MediaController'
import Auth from './Auth'
import RecipeController from './RecipeController'
import RecipeLogController from './RecipeLogController'
import RecipeImportController from './RecipeImportController'
import SourceController from './SourceController'
import CategoryController from './CategoryController'
import Admin from './Admin'
const Controllers = {
    SharedRecipeController: Object.assign(SharedRecipeController, SharedRecipeController),
MediaController: Object.assign(MediaController, MediaController),
Auth: Object.assign(Auth, Auth),
RecipeController: Object.assign(RecipeController, RecipeController),
RecipeLogController: Object.assign(RecipeLogController, RecipeLogController),
RecipeImportController: Object.assign(RecipeImportController, RecipeImportController),
SourceController: Object.assign(SourceController, SourceController),
CategoryController: Object.assign(CategoryController, CategoryController),
Admin: Object.assign(Admin, Admin),
}

export default Controllers