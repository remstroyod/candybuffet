
const fs = require('fs');
const path = require('path');
const { src, dest, watch, parallel } = require('gulp');
const sass = require('gulp-sass')(require('sass'));
const postcss = require('gulp-postcss');
const autoprefixer = require('autoprefixer');

const landings = fs.readdirSync(__dirname, { withFileTypes: true })
  .filter((d) => d.isDirectory() && fs.existsSync(path.join(__dirname, d.name, 'scss')))
  .map((d) => d.name);

function build(id) {
  const task = () => src(`${id}/scss/[^_]*.scss`, { sourcemaps: true })
    .pipe(sass({ style: 'compressed' }).on('error', sass.logError))
    .pipe(postcss([autoprefixer()]))
    .pipe(dest(`../../dist/landings/${id}`, { sourcemaps: '.' }));
  task.displayName = `css:${id}`;
  return task;
}

const all = parallel(...landings.map(build));

exports.build = all;
exports.default = all;
exports.watch = () => {
  landings.forEach((id) => watch(`${id}/scss/**/*.scss`, { ignoreInitial: false }, build(id)));
};
