import {bs} from '../build-settings.js'
import {plugins} from '../gulp-config/plugins.js'

export const serve = () => {
  plugins.browserSync.init({
    proxy: bs.browserSyncSetting.domain,
    browser: bs.browserSyncSetting.browser,
    open: bs.browserSyncSetting.open,
    notify: false,
    port: bs.browserSyncSetting.port
  })
}