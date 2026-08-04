import {dir} from '../gulp-config/path.js'
import {plugins} from '../gulp-config/plugins.js'

import svgSymbols from 'gulp-svg-symbols'

const sprite = (svgSrcPath, svgDestPath) => {
  return app.gulp.src(svgSrcPath)
    .pipe(plugins.svgMin({
      plugins: [
        {
          name: 'preset-default',
          params: {
            overrides: {
              cleanupIDs: false,
            }
          },
        },
        {cleanupIDs: false}
      ]
    }))
    .pipe(svgSymbols({
      // title: '%f icon',
      svgAttrs: {
        class: 'svg-icon-sprite'
      },
      templates: plugins.gulpIf(!app.isProd,['default-svg', 'default-css', 'default-demo'], ['default-svg']),
      collapseGroups: false,
      removeEmptyContainers: false
    }))
    .pipe(app.gulp.dest(svgDestPath))
}

export const taskSvgIconSymbols = async () => {
  sprite(dir.svgSymbols.srcIcon, dir.svgSymbols.buildIcon)
}