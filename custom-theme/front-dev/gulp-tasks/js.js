import {dir} from '../gulp-config/path.js'

import named from 'vinyl-named'
import webpack from 'webpack-stream'

const defaultJsSrc = dir.js.src
const js = (srcPath, buildPath) => {
  return app.gulp.src(srcPath)
    .pipe(named())
    .pipe(webpack(
      {
        devtool: !app.isProd ? 'source-map' : false,
        mode: app.isProd ? 'production' : 'development',
        module: {
          rules: [
            {
              test: /\.(js)$/,
              exclude: /(node_modules)/,
              loader: 'babel-loader',
              options: {
                presets: ['@babel/preset-env'],
                plugins: ['@babel/plugin-transform-runtime']
              }
            }
          ]
        },
        output: {filename: '[name].js'}
      }
    ))
    .pipe(app.gulp.dest(buildPath))
}

export const taskJs = async () => {
  js(defaultJsSrc, dir.js.build)
}