# Silverstripe advertisements module
[![Build Status](https://travis-ci.org/sunnysideup/silverstripe-advertisements.svg?branch=master)](https://travis-ci.org/sunnysideup/silverstripe-advertisements)
[![Scrutinizer Code Quality](https://scrutinizer-ci.com/g/sunnysideup/silverstripe-advertisements/badges/quality-score.png?b=master)](https://scrutinizer-ci.com/g/sunnysideup/silverstripe-advertisements/?branch=master)
[![codecov.io](https://codecov.io/github/sunnysideup/silverstripe-advertisements/coverage.svg?branch=master)](https://codecov.io/github/sunnysideup/silverstripe-advertisements?branch=master)

[![Latest Stable Version](https://poser.pugx.org/sunnysideup/advertisements/version)](https://packagist.org/packages/sunnysideup/advertisements)
[![License](https://poser.pugx.org/sunnysideup/advertisements/license)](https://packagist.org/packages/sunnysideup/advertisements)
[![Monthly Downloads](https://poser.pugx.org/sunnysideup/advertisements/d/monthly)](https://packagist.org/packages/sunnysideup/advertisements)


## TL;DR

Adds slides / advertisements to any Silverstripe
website page using the jQuery cycle extension.


This functionality is typically used on a HomePage
with around five slides providing the visitor with
key information and / or recent news.


### Developer

Nicolaas Francken [at] sunnysideup.co.nz


### Requirements

see composer.json
HIGHLY RECOMMENDED: dataobjectsorter

 - http://sunny.svnrepository.com/svn/sunny-side-up-general/dataobjectsorter OR
 - https://github.com/sunnysideup/silverstripe-dataobjectsorter


### Documentation

Please contact author for more details.

Any bug reports and/or feature requests will be
looked at in detail

We are also very happy to provide personalised support
for this module in exchange for a small donation.

also see:

- http://jquery.malsup.com/cycle/options.html
- http://jquery.malsup.com/cycle/browser.html


### Installation Instructions

1. Find out how to add modules to SS and add module as per usual.

2. Review configs and add entries to app/_config/config.yml
(or similar) as necessary.
In the _config/ folder of this module
you can usually find some examples of config options (if any).

3. add

<% include AdvertisementsHolder %> to your templates...

4. theme CSS and make sure to set a width and a height for the slides!

5. create your own js code.  If your project is called "app" then the location of the file should be:

app/javascript/AdvertisementsExecutive.js


## Requirements



See [composer.json](composer.json) for details


### Suggested Modules



See [composer.json](composer.json) for details


## Installation


```
composer require sunnysideup/advertisements
```

### Configuration



In the `_config` folder you will find the `advertisements.yml.example`
file that shows options for the configuration of this module.

We recommend that you:

  1. copy these `advertisements.yml.example` files into your
`app/_config` folder (where available - otherwise search for `private static $` in the module to see what can be configured)
  2. remove the .example extension,
  3. delete the lines you do not care about, and
  4. adjust the configurations that you would like to use.


## Contributing



We welcome any contributions. See [CONTRIBUTING.md](CONTRIBUTING.md) for more details.

## Paid assistance



You can pay us to create an improved / adapted version of this module for your own projects.  Please contact us if you like to find out more: [www.sunnysideup.co.nz](http://www.sunnysideup.co.nz).  For exmaple, we can write tests for this module.  

## Author



Sunny Side Up Ltd.


## Care to see more modules?

To find other modules, please visit [ssmods.com](http://ssmods.com/).
