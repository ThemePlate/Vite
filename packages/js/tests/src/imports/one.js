import base from './base';
import common from './common';
import './one.css';

console.log( `One: ${base} ${common}` );

import( './lazy' ).then( ( value ) => console.log( `Lazy ${value.default}` ) );
