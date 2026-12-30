import LoginController from './LoginController'
import RegisterController from './RegisterController'
import ProfileController from './ProfileController'
const Auth = {
    LoginController: Object.assign(LoginController, LoginController),
RegisterController: Object.assign(RegisterController, RegisterController),
ProfileController: Object.assign(ProfileController, ProfileController),
}

export default Auth