import UserController from './UserController'
import BackupController from './BackupController'
import SystemController from './SystemController'
import LoginLogController from './LoginLogController'
import AboutController from './AboutController'
const Admin = {
    UserController: Object.assign(UserController, UserController),
BackupController: Object.assign(BackupController, BackupController),
SystemController: Object.assign(SystemController, SystemController),
LoginLogController: Object.assign(LoginLogController, LoginLogController),
AboutController: Object.assign(AboutController, AboutController),
}

export default Admin