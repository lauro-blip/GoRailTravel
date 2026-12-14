@php($why = $content['why'])
<x-feature-grid :image="$why['image']" :eyebrow="$why['eyebrow']" :title="$why['title']" intro="What to expect when you plan your rail journey with us." :items="$why['items']" />
