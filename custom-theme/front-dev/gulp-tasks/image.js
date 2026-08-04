import {dir} from '../gulp-config/path.js'
import {plugins} from '../gulp-config/plugins.js'

import webp from 'gulp-webp'

export const taskImage = () => {
  return app.gulp.src([dir.images.src])
    .pipe(plugins.changed(dir.images.build))
    .pipe(plugins.changed(dir.images.build))
    .pipe(webp({quality: 90}))
    .pipe(app.gulp.dest(dir.images.build))
}
