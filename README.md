# Craft Vimeo plugin for Craft CMS 4.x

Add Vimeo field to admin, and the possibility to turn og communication with Vimeo to fetch images, text captions and metadata.

## Requirements

This plugin requires Craft CMS 4.x

## Installation

To install the plugin, follow these instructions.

1.  Open your terminal and go to your Craft project:

        cd /path/to/project

2.  Register repository:

        ...
        "repositories": [
          ...
          {
            "type": "vcs",
            "url": "https://git1.apt.no/open/craft-vimeo.git"
          }
        ],
        ...

3.  Then tell Composer to load the plugin:

        composer require apt/craft-vimeo

4.  In the Control Panel, go to Settings → Plugins and click the “Install” button for Craft Vimeo.

## Using the api

The plugin will try to fetch direct video link, images, text captions and metadata. To get access to direkt video link, you need Pro, Business, Premium, Standard, Advanced, or Enterprise membership.

The api has limits to number of calls according to your plan. [You can read details here.](https://developer.vimeo.com/guidelines/rate-limiting)

To use the api, you need to get __client id__, __client secret__ and __access token__ from Vimeo. 
[You can find the docs about the api here.](https://developer.vimeo.com/api/guides/start)

To activate use of the Viemo api, click on __Settings__ -> __Craft Vimeo__ in Craft control panel. Fill inn the keys you have generated in your new app on Vimeo and activate use of api. 

## Creating a new field

When you crate a new field you have three fields settings:

1. Use title: It will display a title field in admin where you can override the title delivered from Vimeo.
2. Use description: It will display a description field in admin where you can override the description delivered from Vimeo.
3. Default text track language: If you are using captions, you can select a language that will be turned on by default.

## Use vimeo embed
```twig
<div style="padding:177.78% 0 0 0;position:relative;">
  <iframe 
    src="https://player.vimeo.com/video/{{ entry.vimeo.code }}?h=6e0f6c00bc&amp;badge=0&amp;autopause=0&amp;player_id=0&amp;app_id=58479" 
    frameborder="0" 
    allow="autoplay; fullscreen; picture-in-picture" 
    allowfullscreen 
    style="position:absolute;top:0;left:0;width:100%;height:100%;" 
    title="{{ entry.vimeo.title }}"></iframe>
</div>
<script src="https://player.vimeo.com/api/player.js"></script>
```

## Use your own player

There are multiple methods to show the vimeo film in out own player. You can use twig filter to get values, or use php.

### Twig filters to get usable data

#### Get single video source
The twig filter takes two parameters, the quality of the file and the sortorder of the files. Some qualities has the same name, and the sortorder determines if you want the highes or lowes quality. 

Vimeo delivers a set of qualities:

* sd: rendition 240p, 360p, 540p
* hd: rendition 720p
* hls: rendition adaptive

sortorder is 'small' by default.

```twig
{% set videoSource = entry.vimeo|vimeo_source('hd', 'small') %}
```
output:
```
https://player.vimeo.com/.../rendition/720p/file.mp4?loc=external...
```

#### Get direct video source set
```twig
{% set videoSources = entry.vimeo|vimeo_sources %}
```

output:
```javascript
[
  {
    src: 'https://player.vimeo.com/.../file.mp4?loc...',
    width: 426,
    height: 240,
  },
  {
    src: 'https://player.vimeo.com/.../file.mp4?loc...',
    width: 640,
    height: 360,
  },
  {
    src: 'https://player.vimeo.com/.../file.mp4?loc...',
    width: 960,
    height: 540,
  },
  {
    src: 'https://player.vimeo.com/.../file.mp4?loc...',
    width: 1280,
    height: 720,
  }
]
```

#### Get poster images
##### thumb
The twig filter takes one optional paramater wich will be added to the image tag.
```twig
{{ entry.vimeo|vimeo_thumb({ sizes: '100vw', alt: 'foobar' }) }}
```

output:
```html
<img 
  src="https://i.vimeocdn.com/video/..._100x75?r=pad" 
  srcset="https://i.vimeocdn.com/video/..._200x150?r=pad 200w, https://i.vimeocdn.com/video/..._295x166?r=pad 295w, https://i.vimeocdn.com/video/..._640x360?r=pad 640w, https://i.vimeocdn.com/video/..._960x540?r=pad 960w, https://i.vimeocdn.com/video/..._1280x720?r=pad 1280w, https://i.vimeocdn.com/video/..._1920x1080?r=pad 1920w"
  sizes="100vw" 
  alt="foobar" 
/>
```

##### src
```twig
{{ entry.vimeo|vimeo_poster_src }}
```

output:
```
https://i.vimeocdn.com/video/..._100x75?r=pad
```

##### srcset
```twig
{{ entry.vimeo|vimeo_poster_srcset }}
```
output:
```
https://i.vimeocdn.com/video/..._100x75?r=pad 100w, https://i.vimeocdn.com/video/..._200x150?r=pad 200w, https://i.vimeocdn.com/video/..._295x166?r=pad 295w, https://i.vimeocdn.com/video/..._640x360?r=pad 640w, https://i.vimeocdn.com/video/..._960x540?r=pad 960w, https://i.vimeocdn.com/video/..._1280x720?r=pad 1280w, https://i.vimeocdn.com/video/..._1920x1080?r=pad 1920w
```

#### Get text tracks (captions)
```twig
{% set textTracks = entry.vimeo|vimeo_text_tracks %}
```

output:
```javascript
[
  {
    label: "English (auto-generated)"
    kind: "captions"
    srcLang: "en"
    src: "/craft-vimeo/track?uri=..."
    default: false
  },
  {
    label: "Bokmål"
    kind: "captions"
    srcLang: "nb"
    src: "/craft-vimeo/track?uri=..."
    default: true
  }
]
```

#### Get duration
```twig
{{ block.vimeo|vimeo_duration }}
```
output:
```
01:25
```

#### Get aspect ratio of film
```twig
{{ block.vimeo|vimeo_ratio }}
```
output:
```
1.7763157894737
```

### Example of use with video tag.

```twig
<video src="{{ entry.vimeo|vimeo_source('sd') }}" poster="{{ entry.vimeo|vimeo_poster_src }}" >
  {% for track in entry.vimeo|vimeo_text_tracks %}
      <track kind="{{ track.kind }}" src="{{ track.src }}" srclang="{{ track.srcLang }}" label="{{ track.label }}" default="{{ track.default }}" />
  {% endfor %}
</video>
```

### Access field directly

#### Object

The field you get from the plugin vil be a model of Film.

```javascript

  Film {
    url: 'https://vimeo.com/manage/videos/789112752',
    code: '789112752',
    title: 'Foo bar',
    description: 'Foo bar baz',
    duration: 85,
    width: 608,
    height: 1080,
    images: [
      {
        url: "https://i.vimeocdn.com/video/..._100x75?r=pad"
        width: 100
        height: 75
      },
      {
        url: "https://i.vimeocdn.com/video/..._200x150?r=pad"
        width: 200
        height: 150
      },
      ...
    ],
    files: [
      {
        quality: "sd",
        rendition: "240p",
        type: "video/mp4",
        width: 240,
        height: 426,
        link: "https://player.vimeo.com/.../240p/file.mp4?loc=...",
        created_time: "2022-10-25T14:37:15+00:00",
        fps: 29.97002997003,
        size: 5561166,
        md5: null,
        public_name: "240p",
        size_short: "5.3MB",
      },
      {
        quality: "sd",
        rendition: "540p",
        type: "video/mp4",
        width: 540,
        height: 960,
        link: "https://player.vimeo.com/.../540p/file.mp4?loc...",
        created_time: "2022-10-25T14:40:25+00:00",
        fps: 29.97002997003,
        size: 19512772,
        md5: null,
        public_name: "540p",
        size_short: "18.61MB",
      },
      {
        quality: "sd",
        rendition: "360p",
        type: "video/mp4",
        width: 360,
        height: 640,
        link: "https://player.vimeo.com/.../360p/file.mp4?loc...",
        created_time: "2022-10-25T14:40:25+00:00",
        fps: 29.97002997003,
        size: 10207921,
        md5: null,
        public_name: "360p",
        size_short: "9.74MB",
      },
      {
        quality: "hls",
        rendition: "adaptive",
        type: "video/mp4",
        width: 360,
        height: 640,
        link: "https://player.vimeo.com/external/763802741.m3u8?s=...",
        created_time: "2022-10-25T14:40:25+00:00",
        fps: 29.97002997003,
        size: 5561166,
        md5: null,
        public_name: "240p",
        size_short: "5.3MB",
      }
    ],
    textTracks: [
      {
        uri: "/videos/763802741/texttracks/50119833",
        active: true,
        type: "captions",
        language: "en-x-autogen",
        display_language: "English (auto-generated)",
        id: 50119833,
        link: "https://captions.cloud.vimeo.com/captions/50119833.vtt?...",
        link_expires_time: 1673890468,
        hls_link: "https://captions.cloud.vimeo.com/captions/50119833.vtt?...",
        hls_link_expires_time: 1673890468,
        name: "auto_generated_captions.vtt",
      }
    ],
    defaultLocale: 'nb',
    user: {
      url: "https://vimeo.com/user...",
      location: "Foo",
      name: "Foo",
    }
  }
```

#### Special functions
Check if video has a direct file of a certain quality.

```php

if($entry->vimeo->hasDirectFile('hd', 'small')) {
  ...
}
```

Get aspect ratio:

```php
$ratio = $entry->vimeo->getRatio();
```

Get text tracks:

```php
$textTracks = $entry->vimeo->getTextTracks();
```

Output: See twig filter above.

