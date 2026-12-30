import AdminUserController from './AdminUserController'
import AdminLoginLogController from './AdminLoginLogController'
import AdminSettingsController from './AdminSettingsController'
import AdminAboutController from './AdminAboutController'
const Admin = {
    AdminUserController: Object.assign(AdminUserController, AdminUserController),
AdminLoginLogController: Object.assign(AdminLoginLogController, AdminLoginLogController),
AdminSettingsController: Object.assign(AdminSettingsController, AdminSettingsController),
AdminAboutController: Object.assign(AdminAboutController, AdminAboutController),
}

export default Admin